<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\EventStatusChange;
use App\Models\Registration;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Жизненный цикл мероприятия: допустимые переходы статусов и их последствия.
 */
class EventStatusService
{
    public function __construct(
        private EventRegistrationService $registrations,
        private AuditLogger $audit,
        private Notifier $notifier,
        private StatsService $stats,
    ) {}

    /** Статусы, которые администратор может выбрать прямо сейчас (с учётом условий). */
    public function availableTransitions(Event $event): array
    {
        return array_values(array_filter(
            $event->status->allowedTransitions(),
            fn (EventStatus $to) => $this->conditionError($event, $to, $to === EventStatus::Cancelled ? 'xxxxxxxxxx' : null) === null,
        ));
    }

    /**
     * Смена статуса. $actor = null — переход выполняет система.
     */
    public function transition(Event $event, EventStatus $to, ?User $actor, ?string $comment = null): Event
    {
        return DB::transaction(function () use ($event, $to, $actor, $comment) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            $from = $event->status;

            if (! $from->canTransitionTo($to)) {
                throw BusinessRuleException::trans('status_transition_invalid', ['from' => $from->label(), 'to' => $to->label()]);
            }
            $error = $this->conditionError($event, $to, $comment);
            if ($error !== null) {
                throw new BusinessRuleException($error);
            }

            $event->status = $to;
            if ($to === EventStatus::Cancelled) {
                $event->cancel_reason = $comment;
            }
            $event->version++;
            $event->save();

            EventStatusChange::create([
                'event_id' => $event->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'user_id' => $actor?->id,
                'comment' => $comment ?: ($actor ? null : 'Автоматически по окончании периода регистрации'),
            ]);
            $this->audit->log('event.status_changed', $event, ['status' => $from->value], ['status' => $to->value, 'comment' => $comment], $actor ?? false);

            match ($to) {
                EventStatus::Closed => $this->onClosed($event),
                EventStatus::Cancelled => $this->onCancelled($event, (string) $comment),
                default => null,
            };

            $this->notifyConfirmedMembers($event, $from, $to);
            $this->stats->forget();

            return $event;
        });
    }

    /**
     * Автоматическое закрытие регистрации (php artisan events:close-registrations).
     * Идемпотентна: обрабатывает только мероприятия в статусе «Регистрация открыта» с истёкшим периодом.
     */
    public function closeDueRegistrations(): int
    {
        $ids = Event::where('status', EventStatus::Open->value)
            ->where('registration_ends_at', '<', now())
            ->pluck('id');
        $count = 0;
        foreach ($ids as $id) {
            try {
                $event = Event::findOrFail($id);
                if ($event->status === EventStatus::Open && $event->registration_ends_at->isPast()) {
                    $this->transition($event, EventStatus::Closed, null);
                    $count++;
                }
            } catch (BusinessRuleException) {
                // статус уже изменён параллельно — пропускаем
            }
        }

        return $count;
    }

    /** Текст ошибки, если условие перехода не выполнено, иначе null. */
    private function conditionError(Event $event, EventStatus $to, ?string $comment): ?string
    {
        $from = $event->status;

        return match (true) {
            $from === EventStatus::Draft && $to === EventStatus::Open && ! $event->registration_ends_at->isFuture() => __('messages.event_open_requires_future_deadline'),
            $from === EventStatus::Open && $to === EventStatus::Draft && Registration::where('event_id', $event->id)->exists() => __('messages.event_has_registrations'),
            $from === EventStatus::Closed && $to === EventStatus::Open && (! $event->starts_at->isFuture() || ! $event->registration_ends_at->isFuture()) => __('messages.event_reopen_conditions'),
            $from === EventStatus::Closed && $to === EventStatus::Completed && now()->lessThan($event->ends_at) => __('messages.event_not_finished', ['datetime' => LocalTime::format($event->ends_at)]),
            $to === EventStatus::Cancelled && mb_strlen(trim((string) $comment)) < 10 => __('messages.cancel_reason_required'),
            default => null,
        };
    }

    /** Закрытие регистрации: лист ожидания истекает, состав подтверждённых регистраций фиксируется. */
    private function onClosed(Event $event): void
    {
        $waitlist = Registration::where('event_id', $event->id)->where('status', RegistrationStatus::Waitlist->value)
            ->with('team')->lockForUpdate()->get();
        foreach ($waitlist as $registration) {
            $registration->status = RegistrationStatus::WaitlistExpired;
            $registration->cancelled_at = now();
            $registration->save();
            $this->audit->log('registration.waitlist_expired', $registration, ['status' => 'waitlist'], ['status' => 'waitlist_expired'], false);
            $this->notifier->send(
                $this->notifier->teamCaptain($registration->team),
                'waitlist_expired',
                "Регистрация на мероприятие «{$event->title}» закрыта. Команда «{$registration->team->name}» не подтверждена: лист ожидания истёк.",
                route('events.show', $event),
            );
        }

        Registration::where('event_id', $event->id)->where('status', RegistrationStatus::Confirmed->value)
            ->whereNull('snapshot_locked_at')->update(['snapshot_locked_at' => now()]);
    }

    /** Отмена мероприятия: все действующие регистрации прекращают действие, участникам — уведомления и письма (через очередь). */
    private function onCancelled(Event $event, string $reason): void
    {
        $active = Registration::where('event_id', $event->id)->whereIn('status', RegistrationStatus::activeValues())
            ->with('team')->lockForUpdate()->get();
        foreach ($active as $registration) {
            $old = $registration->status;
            $registration->status = RegistrationStatus::CancelledByEvent;
            $registration->cancelled_at = now();
            $registration->cancel_reason = $reason;
            $registration->save();
            $this->audit->log('registration.cancelled_by_event', $registration, ['status' => $old->value], ['status' => 'cancelled_event'], false);

            $members = $this->notifier->teamMembers($registration->team);
            $this->notifier->send($members, 'event_cancelled', "Мероприятие «{$event->title}» отменено. Причина: {$reason}", route('events.show', $event));
            foreach ($members as $member) {
                Mail::to($member->email)->queue(new EventCancelledMail($event, $member->name, $reason));
            }
        }
    }

    private function notifyConfirmedMembers(Event $event, EventStatus $from, EventStatus $to): void
    {
        if (! in_array($to, [EventStatus::Closed, EventStatus::Completed, EventStatus::Open], true) || $from === EventStatus::Draft) {
            return;
        }
        $userIds = DB::table('registration_members')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->where('registrations.event_id', $event->id)
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->pluck('registration_members.user_id');
        $this->notifier->send(
            User::whereIn('id', $userIds)->get(),
            'event_status',
            "Статус мероприятия «{$event->title}» изменён: {$to->label()}.",
            route('events.show', $event),
        );
    }
}
