<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Жизненный цикл мероприятия (раздел 7.5). */
class EventStatusService
{
    public function __construct(
        private Notifier $notifier,
        private AuditLogger $audit,
        private StatsService $stats,
    ) {}

    /**
     * @param  User|false  $actor  false — автоматический переход («Система»)
     */
    public function transition(Event $event, EventStatus $to, User|false $actor, ?string $comment = null): Event
    {
        $event = DB::transaction(function () use ($event, $to, $actor, $comment) {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $from = $event->status;

            if (! $from->canTransitionTo($to)) {
                throw new BusinessRuleException(__('messages.invalid_transition', ['from' => $from->label(), 'to' => $to->label()]));
            }
            $this->assertCondition($event, $from, $to, $comment);

            $event->status = $to;
            if ($to === EventStatus::Cancelled) {
                $event->cancel_reason = trim((string) $comment);
            }
            $event->version++;
            $event->save();

            EventStatusHistory::create([
                'event_id' => $event->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'user_id' => $actor ? $actor->id : null,
                'comment' => $comment,
            ]);

            match ($to) {
                EventStatus::Closed => $this->expireWaitlist($event),
                EventStatus::Cancelled => $this->cancelRegistrations($event, (string) $comment),
                default => $this->notifyStatusChange($event, $from, $to),
            };

            $this->audit->log('event.status_changed', $event, ['status' => $from->value], ['status' => $to->value, 'comment' => $comment], $actor);
            DB::afterCommit(fn () => $this->stats->forget());

            return $event;
        });

        return $event;
    }

    /** Автоматическое закрытие регистрации (php artisan events:close-registrations). */
    public function closeExpiredRegistrations(): int
    {
        $count = 0;
        $ids = Event::where('status', EventStatus::Open->value)
            ->where('registration_ends_at', '<=', now())
            ->pluck('id');

        foreach ($ids as $id) {
            try {
                $event = Event::find($id);
                if ($event && $event->status === EventStatus::Open) {
                    $this->transition($event, EventStatus::Closed, false, 'Автоматическое закрытие по окончании периода регистрации');
                    $count++;
                }
            } catch (BusinessRuleException) {
                // Статус уже изменён параллельно — команда идемпотентна.
            }
        }

        return $count;
    }

    private function assertCondition(Event $event, EventStatus $from, EventStatus $to, ?string $comment): void
    {
        $now = now();

        if ($to === EventStatus::Cancelled) {
            if (mb_strlen(trim((string) $comment)) < 10) {
                throw new BusinessRuleException(__('messages.cancel_reason_required'));
            }

            return;
        }

        match ([$from, $to]) {
            [EventStatus::Draft, EventStatus::Open] => $event->registration_ends_at->lte($now)
                ? throw new BusinessRuleException(__('messages.transition_open_requires_future')) : null,
            [EventStatus::Open, EventStatus::Draft] => $event->registrations()->exists()
                ? throw new BusinessRuleException(__('messages.transition_draft_has_registrations')) : null,
            [EventStatus::Closed, EventStatus::Open] => match (true) {
                $event->starts_at->lte($now) => throw new BusinessRuleException(__('messages.transition_reopen_started')),
                $event->registration_ends_at->lte($now) => throw new BusinessRuleException(__('messages.transition_reopen_extend')),
                default => null,
            },
            [EventStatus::Closed, EventStatus::Completed] => $event->ends_at->gt($now)
                ? throw new BusinessRuleException(__('messages.transition_complete_early')) : null,
            default => null,
        };
    }

    /** Закрытие регистрации: лист ожидания истекает, состав подтверждённых фиксируется. */
    private function expireWaitlist(Event $event): void
    {
        $waitlist = EventRegistration::with('team')->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlist->value)->lockForUpdate()->get();

        foreach ($waitlist as $registration) {
            $registration->status = RegistrationStatus::WaitlistExpired;
            $registration->cancelled_at = now();
            $registration->save();
            $this->notifier->teamCaptain($registration->team, 'waitlist_expired',
                "Регистрация на мероприятие «{$event->title}» закрыта. Команда «{$registration->team->name}» не попала в состав участников: лист ожидания истёк.",
                route('events.show', $event));
        }

        $this->notifyStatusChange($event, EventStatus::Open, EventStatus::Closed);
    }

    /** Отмена мероприятия: все действующие регистрации прекращаются, участникам — уведомление и письмо (очередь). */
    private function cancelRegistrations(Event $event, string $reason): void
    {
        $registrations = EventRegistration::with('team')->where('event_id', $event->id)
            ->whereIn('status', RegistrationStatus::activeValues())->lockForUpdate()->get();

        $userIds = collect();
        foreach ($registrations as $registration) {
            $ids = $registration->team->activeMembers()->pluck('user_id')
                ->merge($registration->members()->pluck('user_id'));
            $userIds = $userIds->merge($ids);

            $registration->status = RegistrationStatus::CancelledByEvent;
            $registration->cancelled_at = now();
            $registration->reason = $reason;
            $registration->save();
        }

        $users = User::whereIn('id', $userIds->unique())->get();
        $this->notifier->users($users, 'event_cancelled',
            "Мероприятие «{$event->title}» отменено. Причина: {$reason}", route('events.show', $event));

        DB::afterCommit(function () use ($users, $event, $reason) {
            foreach ($users as $user) {
                Mail::to($user->email)->queue(new EventCancelledMail($event, $user->name, $reason));
            }
        });
    }

    private function notifyStatusChange(Event $event, EventStatus $from, EventStatus $to): void
    {
        $userIds = DB::table('registration_members as rm')
            ->join('event_registrations as r', 'r.id', '=', 'rm.event_registration_id')
            ->where('r.event_id', $event->id)->where('r.status', RegistrationStatus::Confirmed->value)
            ->pluck('rm.user_id');
        if ($userIds->isEmpty()) {
            return;
        }
        $this->notifier->users(User::whereIn('id', $userIds)->get(), 'event_status',
            "Статус мероприятия «{$event->title}» изменён: «{$from->label()}» → «{$to->label()}».",
            route('events.show', $event));
    }
}
