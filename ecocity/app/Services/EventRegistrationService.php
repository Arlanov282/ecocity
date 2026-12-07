<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Регистрация команд на мероприятия, подсчёт мест, лист ожидания,
 * синхронизация состава регистраций при изменении состава команды (раздел 8).
 *
 * Порядок блокировок во всех операциях: команда → мероприятия (по возрастанию id).
 */
class EventRegistrationService
{
    public function __construct(
        private Notifier $notifier,
        private AuditLogger $audit,
    ) {}

    /** Занятые места = люди в подтверждённых регистрациях. */
    public function occupiedSeats(int $eventId): int
    {
        return DB::table('registration_members as rm')
            ->join('event_registrations as r', 'r.id', '=', 'rm.event_registration_id')
            ->where('r.event_id', $eventId)
            ->where('r.status', RegistrationStatus::Confirmed->value)
            ->count();
    }

    public function freeSeats(Event $event): int
    {
        return max(0, $event->capacity - $this->occupiedSeats($event->id));
    }

    /** @return list<int> */
    public function activeMemberIds(Team $team): array
    {
        return TeamMember::where('team_id', $team->id)->whereNull('left_at')
            ->orderBy('joined_at')->pluck('user_id')->all();
    }

    public function activeRegistration(Event $event, Team $team): ?EventRegistration
    {
        return EventRegistration::where('event_id', $event->id)->where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::activeValues())->first();
    }

    /** Проверка «регистрация реально открыта» при каждой операции (даже без планировщика). */
    public function assertAcceptsRegistrations(Event $event): void
    {
        if ($event->status !== EventStatus::Open || now()->gt($event->registration_ends_at)) {
            throw new BusinessRuleException(__('messages.registration_closed', ['event' => $event->title]));
        }
        if ($event->registrationNotStarted()) {
            throw new BusinessRuleException(__('messages.registration_not_started', [
                'event' => $event->title,
                'datetime' => fmt_dt($event->registration_starts_at),
            ]));
        }
    }

    /** Действующая регистрация команды на пересекающееся по времени мероприятие. */
    public function findOverlap(Team $team, Event $event): ?Event
    {
        return Event::query()
            ->whereKeyNot($event->id)
            ->where('status', '!=', EventStatus::Cancelled->value)
            ->where('starts_at', '<', $event->ends_at)
            ->where('ends_at', '>', $event->starts_at)
            ->whereHas('registrations', fn ($q) => $q->where('team_id', $team->id)
                ->whereIn('status', RegistrationStatus::activeValues()))
            ->orderBy('starts_at')
            ->first();
    }

    /**
     * Регистрация команды. При нехватке мест — ошибка с предложением встать
     * в лист ожидания; с $toWaitlist = true команда ставится в очередь.
     */
    public function register(Event $event, Team $team, User $actor, bool $toWaitlist = false): EventRegistration
    {
        return DB::transaction(function () use ($event, $team, $actor, $toWaitlist) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            // SELECT … FOR UPDATE: параллельные регистрации на одно мероприятие выполняются строго по очереди.
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($team->isDisbanded()) {
                throw new BusinessRuleException(__('messages.team_disbanded'));
            }
            $this->assertAcceptsRegistrations($event);

            if ($this->activeRegistration($event, $team)) {
                throw new BusinessRuleException(__('messages.already_registered', ['team' => $team->name]));
            }

            $memberIds = $this->activeMemberIds($team);
            $size = count($memberIds);
            $min = (int) config('ecocity.min_team_size');
            if ($size < $min) {
                throw new BusinessRuleException(__('messages.min_members', ['min' => $min]));
            }

            if ($overlap = $this->findOverlap($team, $event)) {
                throw new BusinessRuleException(__('messages.time_overlap', ['team' => $team->name, 'event' => $overlap->title]));
            }

            $free = $this->freeSeats($event);

            $registration = new EventRegistration([
                'event_id' => $event->id,
                'team_id' => $team->id,
                'team_size' => $size,
                'created_by' => $actor->id,
            ]);

            if ($size <= $free) {
                $this->confirm($registration, $memberIds, $event, $team);
                $this->audit->log('registration.confirmed', $registration, [], ['event_id' => $event->id, 'team_id' => $team->id, 'team_size' => $size], $actor);

                return $registration;
            }

            if (! $toWaitlist) {
                throw new BusinessRuleException(__('messages.not_enough_seats', ['required' => $size, 'available' => $free]));
            }

            $registration->status = RegistrationStatus::Waitlist;
            $registration->waitlisted_at = now();
            $registration->save();
            $this->audit->log('registration.waitlisted', $registration, [], ['event_id' => $event->id, 'team_id' => $team->id, 'team_size' => $size], $actor);

            return $registration;
        });
    }

    /** Отмена регистрации (или выход из листа ожидания) капитаном — только при открытой регистрации. */
    public function cancelByTeam(EventRegistration $registration, User $actor): void
    {
        DB::transaction(function () use ($registration, $actor) {
            Team::whereKey($registration->team_id)->lockForUpdate()->first();
            $event = Event::whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $registration = EventRegistration::whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! $registration->status->isActive()) {
                throw new BusinessRuleException(__('messages.registration_not_active'));
            }
            if ($event->status !== EventStatus::Open || now()->gt($event->registration_ends_at)) {
                throw new BusinessRuleException(__('messages.registration_closed', ['event' => $event->title]));
            }

            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;
            $old = $registration->status->value;
            $registration->status = RegistrationStatus::CancelledByTeam;
            $registration->cancelled_at = now();
            $registration->save();
            $this->audit->log('registration.cancelled', $registration, ['status' => $old], ['status' => $registration->status->value], $actor);

            if ($wasConfirmed) {
                $this->processWaitlist($event);
            }
        });
    }

    /** Исключение команды из мероприятия администратором (с причиной). */
    public function exclude(EventRegistration $registration, User $admin, string $reason): void
    {
        DB::transaction(function () use ($registration, $admin, $reason) {
            $team = Team::whereKey($registration->team_id)->lockForUpdate()->firstOrFail();
            $event = Event::whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $registration = EventRegistration::whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! in_array($event->status, [EventStatus::Open, EventStatus::Closed], true)) {
                throw new BusinessRuleException(__('messages.registration_change_forbidden', ['status' => $event->status->label()]));
            }
            if (! $registration->status->isActive()) {
                throw new BusinessRuleException(__('messages.registration_not_active'));
            }

            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;
            $old = $registration->status->value;
            $registration->status = RegistrationStatus::ExcludedByAdmin;
            $registration->cancelled_at = now();
            $registration->reason = $reason;
            $registration->save();

            $this->notifier->teamMembers($team, 'registration_excluded',
                "Команда «{$team->name}» исключена из мероприятия «{$event->title}». Причина: {$reason}",
                route('events.show', $event));
            $this->audit->log('registration.excluded', $registration, ['status' => $old], ['status' => $registration->status->value, 'reason' => $reason], $admin);

            if ($wasConfirmed) {
                $this->processWaitlist($event);
            }
        });
    }

    /**
     * Обработка листа ожидания (FIFO). Вызывается внутри транзакции, когда
     * строка мероприятия уже заблокирована. Неподходящие команды сохраняют позицию.
     */
    public function processWaitlist(Event $event): int
    {
        $event->refresh();
        if ($event->status !== EventStatus::Open || now()->gt($event->registration_ends_at)) {
            return 0;
        }

        $free = $this->freeSeats($event);
        $min = (int) config('ecocity.min_team_size');
        $confirmed = 0;

        $queue = EventRegistration::with('team')
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlist->value)
            ->orderBy('waitlisted_at')->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($queue as $registration) {
            if ($free <= 0) {
                break;
            }
            $team = $registration->team;
            $memberIds = $this->activeMemberIds($team);
            $size = count($memberIds);

            if ($team->isDisbanded() || $size < $min || $size > $free || $this->findOverlap($team, $event)) {
                continue;
            }

            $this->confirm($registration, $memberIds, $event, $team, fromWaitlist: true);
            $this->audit->log('registration.confirmed_from_waitlist', $registration, ['status' => 'waitlist'], ['status' => 'confirmed', 'team_size' => $size]);
            $free -= $size;
            $confirmed++;
        }

        return $confirmed;
    }

    /**
     * Изменение состава команды (раздел 8.4). Вызывается ДО изменения членства,
     * внутри транзакции, где строка команды уже заблокирована. При нарушении
     * правил бросает исключение — вся операция откатывается.
     *
     * @param  list<int>  $addIds
     * @param  list<int>  $removeIds
     */
    public function applyCompositionChange(Team $team, array $addIds, array $removeIds): void
    {
        $registrations = EventRegistration::where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::activeValues())
            ->lockForUpdate()
            ->get();
        if ($registrations->isEmpty()) {
            return;
        }

        $events = Event::whereIn('id', $registrations->pluck('event_id'))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $currentIds = $this->activeMemberIds($team);
        $newSize = count(array_unique(array_merge(array_diff($currentIds, $removeIds), $addIds)));
        $min = (int) config('ecocity.min_team_size');

        // 1. Проверки для всех мероприятий.
        foreach ($registrations as $registration) {
            $event = $events[$registration->event_id];
            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }
            if ($registration->status !== RegistrationStatus::Confirmed) {
                continue;
            }
            $open = $event->status === EventStatus::Open && now()->lte($event->registration_ends_at);
            if (! $open) {
                throw new BusinessRuleException(__('messages.composition_closed', ['event' => $event->title]));
            }
            if ($newSize < $min) {
                throw new BusinessRuleException(__('messages.min_members', ['min' => $min]));
            }
            if ($addIds) {
                $free = $this->freeSeats($event);
                if (count($addIds) > $free) {
                    throw new BusinessRuleException(__('messages.composition_limit', [
                        'event' => $event->title,
                        'available' => $free,
                        'required' => count($addIds),
                    ]));
                }
            }
        }

        // 2. Применение изменений.
        foreach ($registrations as $registration) {
            $event = $events[$registration->event_id];
            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }
            $registration->team_size = max(1, $newSize);
            $registration->save();

            if ($registration->status === RegistrationStatus::Confirmed) {
                foreach ($addIds as $userId) {
                    RegistrationMember::firstOrCreate(['event_registration_id' => $registration->id, 'user_id' => $userId]);
                }
                if ($removeIds) {
                    RegistrationMember::where('event_registration_id', $registration->id)
                        ->whereIn('user_id', $removeIds)->delete();
                    $this->processWaitlist($event);
                }
            }
        }
    }

    /** Отмена действующих регистраций при расформировании команды. */
    public function cancelForDisband(Team $team): void
    {
        $registrations = EventRegistration::where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::activeValues())->lockForUpdate()->get();
        if ($registrations->isEmpty()) {
            return;
        }
        $events = Event::whereIn('id', $registrations->pluck('event_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($registrations as $registration) {
            $event = $events[$registration->event_id];
            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }
            $open = $event->status === EventStatus::Open && now()->lte($event->registration_ends_at);
            if ($registration->status === RegistrationStatus::Confirmed && ! $open) {
                throw new BusinessRuleException(__('messages.composition_closed', ['event' => $event->title]));
            }
        }

        foreach ($registrations as $registration) {
            $event = $events[$registration->event_id];
            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }
            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;
            $registration->status = RegistrationStatus::CancelledByTeam;
            $registration->cancelled_at = now();
            $registration->reason = LeaveReasonText::DISBANDED;
            $registration->save();
            if ($wasConfirmed) {
                $this->processWaitlist($event);
            }
        }
    }

    /** Подтверждение регистрации: статус + снимок состава + уведомления. */
    private function confirm(EventRegistration $registration, array $memberIds, Event $event, Team $team, bool $fromWaitlist = false): void
    {
        $registration->status = RegistrationStatus::Confirmed;
        $registration->confirmed_at = now();
        $registration->team_size = count($memberIds);
        $registration->save();

        $now = now();
        RegistrationMember::insert(array_map(fn ($id) => [
            'event_registration_id' => $registration->id,
            'user_id' => $id,
            'created_at' => $now,
            'updated_at' => $now,
        ], $memberIds));

        $text = $fromWaitlist
            ? "Команда «{$team->name}» переведена из листа ожидания: регистрация на мероприятие «{$event->title}» подтверждена."
            : "Регистрация команды «{$team->name}» на мероприятие «{$event->title}» подтверждена.";
        $this->notifier->users(User::whereIn('id', $memberIds)->get(), 'registration_confirmed', $text, route('events.show', $event));
    }
}
