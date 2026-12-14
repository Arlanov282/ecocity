<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\Registration;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Регистрация команд на мероприятия, подсчёт мест, лист ожидания,
 * синхронизация состава регистраций при изменении состава команды.
 *
 * Порядок блокировок во всех транзакциях: сначала строка команды, затем строки
 * мероприятий в порядке возрастания id (SELECT … FOR UPDATE) — это исключает взаимоблокировки
 * и гарантирует, что проверка мест и подтверждение выполняются атомарно.
 */
class EventRegistrationService
{
    public function __construct(
        private AuditLogger $audit,
        private Notifier $notifier,
    ) {}

    /** Регистрация команды: подтверждается сразу, если весь состав помещается. */
    public function register(Team $team, Event $event, User $actor): Registration
    {
        return DB::transaction(function () use ($team, $event, $actor) {
            [$team, $event] = $this->lock($team, $event);
            $size = $this->assertCanRegister($team, $event);

            $free = $event->freeSeats();
            if ($size > $free) {
                throw BusinessRuleException::trans('not_enough_seats', ['required' => $size, 'available' => $free]);
            }

            $registration = new Registration(['event_id' => $event->id, 'team_id' => $team->id]);
            $registration->status = RegistrationStatus::Confirmed;
            $registration->team_size = $size;
            $registration->confirmed_at = now();
            $registration->save();
            $this->fillMembers($registration, $team);

            $this->audit->log('registration.confirmed', $registration, [], ['event_id' => $event->id, 'team_id' => $team->id, 'size' => $size], $actor);
            $this->notifier->send(
                $this->notifier->teamMembers($team),
                'registration_confirmed',
                "Регистрация команды «{$team->name}» на мероприятие «{$event->title}» подтверждена.",
                route('events.show', $event),
            );

            return $registration;
        });
    }

    /** Постановка в лист ожидания (отдельное действие капитана при нехватке мест). */
    public function joinWaitlist(Team $team, Event $event, User $actor): Registration
    {
        return DB::transaction(function () use ($team, $event, $actor) {
            [$team, $event] = $this->lock($team, $event);
            $size = $this->assertCanRegister($team, $event);

            if ($size <= $event->freeSeats()) {
                throw BusinessRuleException::trans('waitlist_not_needed');
            }

            $registration = new Registration(['event_id' => $event->id, 'team_id' => $team->id]);
            $registration->status = RegistrationStatus::Waitlist;
            $registration->team_size = $size;
            $registration->waitlisted_at = now();
            $registration->save();

            $this->audit->log('registration.waitlisted', $registration, [], ['event_id' => $event->id, 'team_id' => $team->id, 'size' => $size], $actor);

            return $registration;
        });
    }

    /** Отмена регистрации (или выход из листа ожидания) капитаном — только пока регистрация открыта. */
    public function cancelByCaptain(Registration $registration, User $actor): Registration
    {
        return DB::transaction(function () use ($registration, $actor) {
            $team = Team::lockForUpdate()->findOrFail($registration->team_id);
            $event = Event::lockForUpdate()->findOrFail($registration->event_id);
            $registration = Registration::lockForUpdate()->findOrFail($registration->id);

            if (! $registration->status->isActive()) {
                throw BusinessRuleException::trans('registration_cancel_closed');
            }
            if (! $event->isRegistrationOpenNow()) {
                throw BusinessRuleException::trans('registration_cancel_closed');
            }

            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;
            $old = $registration->status;
            $this->setStatus($registration, RegistrationStatus::CancelledByTeam, $actor);

            $this->audit->log('registration.cancelled', $registration, ['status' => $old->value], ['status' => $registration->status->value], $actor);

            if ($wasConfirmed) {
                $this->processWaitlist($event);
            }

            return $registration;
        });
    }

    /** Исключение команды из мероприятия администратором (с обязательной причиной). */
    public function excludeByAdmin(Registration $registration, User $admin, string $reason): Registration
    {
        return DB::transaction(function () use ($registration, $admin, $reason) {
            $team = Team::lockForUpdate()->findOrFail($registration->team_id);
            $event = Event::lockForUpdate()->findOrFail($registration->event_id);
            $registration = Registration::lockForUpdate()->findOrFail($registration->id);

            if (! $registration->status->isActive() || in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                throw BusinessRuleException::trans('registration_closed', ['event' => $event->title]);
            }

            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;
            $old = $registration->status;
            $this->setStatus($registration, RegistrationStatus::ExcludedByAdmin, $admin, $reason);

            $this->audit->log('registration.excluded', $registration, ['status' => $old->value], ['status' => $registration->status->value, 'reason' => $reason], $admin);
            $this->notifier->send(
                $this->notifier->teamMembers($team),
                'registration_excluded',
                "Команда «{$team->name}» исключена из мероприятия «{$event->title}». Причина: {$reason}",
                route('events.show', $event),
            );

            if ($wasConfirmed) {
                $this->processWaitlist($event);
            }

            return $registration;
        });
    }

    /**
     * Обработка листа ожидания. Вызывается внутри транзакции при заблокированной строке мероприятия.
     * Команды просматриваются в порядке очереди (FIFO); подтверждается каждая команда, весь состав которой
     * помещается в текущие свободные места и для которой выполняются остальные правила.
     * Неподходящие команды сохраняют позицию.
     *
     * @return Collection<int, Registration> подтверждённые регистрации
     */
    public function processWaitlist(Event $event): Collection
    {
        $confirmed = collect();
        $event->refresh();
        if ($event->status !== EventStatus::Open) {
            return $confirmed;
        }

        $free = $event->freeSeats();
        $min = (int) config('ecocity.min_team_size');
        $queue = Registration::where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlist->value)
            ->orderBy('waitlisted_at')->orderBy('id')
            ->with('team')
            ->lockForUpdate()
            ->get();

        foreach ($queue as $registration) {
            if ($free <= 0) {
                break;
            }
            $team = $registration->team;
            $size = $this->activeSize($team);
            if ($size < $min || $size > $free) {
                continue;
            }
            if ($this->findOverlap($team, $event, $registration->id) !== null) {
                continue;
            }

            $registration->status = RegistrationStatus::Confirmed;
            $registration->team_size = $size;
            $registration->confirmed_at = now();
            $registration->save();
            $this->fillMembers($registration, $team);
            $free -= $size;
            $confirmed->push($registration);

            $this->audit->log('registration.waitlist_confirmed', $registration, ['status' => 'waitlist'], ['status' => 'confirmed', 'size' => $size], false);
            $this->notifier->send(
                $this->notifier->teamMembers($team),
                'registration_confirmed',
                "Освободились места: регистрация команды «{$team->name}» на мероприятие «{$event->title}» подтверждена из листа ожидания.",
                route('events.show', $event),
            );
        }

        return $confirmed;
    }

    /**
     * Проверка и применение изменения состава команды (раздел 8.4).
     * Вызывается внутри транзакции после блокировки строки команды, ДО изменения членства.
     * Либо все регистрации обновляются, либо бросается исключение и транзакция откатывается.
     *
     * @param  int  $delta  +1 — участник добавляется, −1 — участник уходит
     */
    public function applyRosterChange(Team $team, User $user, int $delta): void
    {
        $registrations = Registration::where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::activeValues())
            ->lockForUpdate()
            ->get();
        if ($registrations->isEmpty()) {
            return;
        }

        $events = Event::whereIn('id', $registrations->pluck('event_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $currentSize = $this->activeSize($team);
        $newSize = $currentSize + $delta;
        $min = (int) config('ecocity.min_team_size');

        // 1. Проверки для всех мероприятий (ничего не меняем, пока не проверено всё)
        foreach ($registrations as $registration) {
            $event = $events[$registration->event_id];
            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }
            if ($registration->status !== RegistrationStatus::Confirmed) {
                continue;
            }
            if (! $event->isRegistrationOpenNow()) {
                throw BusinessRuleException::trans('roster_closed', ['event' => $event->title]);
            }
            if ($delta > 0) {
                $free = $event->freeSeats();
                if ($free < $delta) {
                    throw BusinessRuleException::trans('roster_no_seats', ['event' => $event->title, 'available' => $free, 'required' => $delta]);
                }
            } elseif ($newSize < $min) {
                throw BusinessRuleException::trans('roster_too_small', ['event' => $event->title, 'min' => $min]);
            }
        }

        // 2. Применение изменений
        foreach ($registrations as $registration) {
            $event = $events[$registration->event_id];
            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }
            if ($registration->status === RegistrationStatus::Waitlist) {
                $registration->team_size = max(1, $newSize);
                $registration->save();

                continue;
            }
            if ($delta > 0) {
                RegistrationMember::firstOrCreate(['registration_id' => $registration->id, 'user_id' => $user->id]);
            } else {
                RegistrationMember::where('registration_id', $registration->id)->where('user_id', $user->id)->delete();
            }
            $registration->team_size = $newSize;
            $registration->save();

            if ($delta < 0) {
                $this->processWaitlist($event);
            }
        }
    }

    /**
     * Отмена всех действующих регистраций при расформировании команды.
     * Подтверждённые регистрации на мероприятия с закрытой регистрацией блокируют расформирование.
     */
    public function cancelAllForDisband(Team $team, User|false $actor): void
    {
        $registrations = Registration::where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::activeValues())
            ->lockForUpdate()
            ->get();
        if ($registrations->isEmpty()) {
            return;
        }
        $events = Event::whereIn('id', $registrations->pluck('event_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($registrations as $registration) {
            $event = $events[$registration->event_id];
            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }
            if ($registration->status === RegistrationStatus::Confirmed && ! $event->isRegistrationOpenNow()) {
                throw BusinessRuleException::trans('roster_closed', ['event' => $event->title]);
            }
        }

        foreach ($registrations as $registration) {
            $event = $events[$registration->event_id];
            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }
            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;
            $this->setStatus($registration, RegistrationStatus::CancelledByTeam, $actor ?: null, 'Команда расформирована');
            $this->audit->log('registration.cancelled', $registration, ['status' => $wasConfirmed ? 'confirmed' : 'waitlist'], ['status' => 'cancelled_team', 'reason' => 'Команда расформирована'], $actor);
            if ($wasConfirmed) {
                $this->processWaitlist($event);
            }
        }
    }

    /** Действующая регистрация команды на мероприятие (если есть). */
    public function activeRegistration(Team $team, Event $event): ?Registration
    {
        return Registration::where('team_id', $team->id)->where('event_id', $event->id)
            ->whereIn('status', RegistrationStatus::activeValues())->first();
    }

    /** Позиция в листе ожидания (1 — первая). */
    public function waitlistPosition(Registration $registration): ?int
    {
        if ($registration->status !== RegistrationStatus::Waitlist) {
            return null;
        }

        return Registration::where('event_id', $registration->event_id)
            ->where('status', RegistrationStatus::Waitlist->value)
            ->where(function ($q) use ($registration) {
                $q->where('waitlisted_at', '<', $registration->waitlisted_at)
                    ->orWhere(fn ($q) => $q->where('waitlisted_at', $registration->waitlisted_at)->where('id', '<', $registration->id));
            })->count() + 1;
    }

    public function activeSize(Team $team): int
    {
        return $team->activeMemberships()->count();
    }

    /** Ищет действующую регистрацию команды на другое мероприятие, пересекающееся по времени. */
    public function findOverlap(Team $team, Event $event, ?int $exceptRegistrationId = null): ?Registration
    {
        return Registration::query()
            ->select('registrations.*')
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->where('registrations.team_id', $team->id)
            ->whereIn('registrations.status', RegistrationStatus::activeValues())
            ->where('registrations.event_id', '!=', $event->id)
            ->when($exceptRegistrationId, fn ($q) => $q->where('registrations.id', '!=', $exceptRegistrationId))
            ->where('events.starts_at', '<', $event->ends_at)
            ->where('events.ends_at', '>', $event->starts_at)
            ->with('event')
            ->first();
    }

    /** Общие проверки регистрации и постановки в лист ожидания; возвращает размер команды. */
    private function assertCanRegister(Team $team, Event $event): int
    {
        if ($team->isDisbanded()) {
            abort(404);
        }
        if ($event->status !== EventStatus::Open) {
            throw BusinessRuleException::trans('registration_closed', ['event' => $event->title]);
        }
        if (now()->lessThan($event->registration_starts_at)) {
            throw BusinessRuleException::trans('registration_not_started', ['event' => $event->title, 'datetime' => LocalTime::format($event->registration_starts_at)]);
        }
        if (now()->greaterThan($event->registration_ends_at)) {
            throw BusinessRuleException::trans('registration_closed', ['event' => $event->title]);
        }
        if ($this->activeRegistration($team, $event) !== null) {
            throw BusinessRuleException::trans('already_registered', ['team' => $team->name]);
        }
        $size = $this->activeSize($team);
        $min = (int) config('ecocity.min_team_size');
        if ($size < $min) {
            throw BusinessRuleException::trans('team_too_small', ['min' => $min]);
        }
        $overlap = $this->findOverlap($team, $event);
        if ($overlap !== null) {
            throw BusinessRuleException::trans('time_overlap', ['team' => $team->name, 'event' => $overlap->event->title]);
        }

        return $size;
    }

    /** @return array{0: Team, 1: Event} */
    private function lock(Team $team, Event $event): array
    {
        $team = Team::lockForUpdate()->findOrFail($team->id);
        $event = Event::lockForUpdate()->findOrFail($event->id);

        return [$team, $event];
    }

    private function fillMembers(Registration $registration, Team $team): void
    {
        $userIds = $team->activeMemberships()->pluck('user_id');
        RegistrationMember::where('registration_id', $registration->id)->whereNotIn('user_id', $userIds)->delete();
        foreach ($userIds as $userId) {
            RegistrationMember::firstOrCreate(['registration_id' => $registration->id, 'user_id' => $userId]);
        }
    }

    public function setStatus(Registration $registration, RegistrationStatus $to, ?User $actor, ?string $reason = null): void
    {
        if (! $registration->status->canTransitionTo($to)) {
            throw BusinessRuleException::trans('registration_closed', ['event' => $registration->event->title ?? '']);
        }
        $registration->status = $to;
        $registration->cancelled_at = now();
        $registration->cancelled_by = $actor?->id;
        $registration->cancel_reason = $reason;
        $registration->save();
    }
}
