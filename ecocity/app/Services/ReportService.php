<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Отчёты строятся агрегирующими SQL-запросами (GROUP BY), без перебора записей в PHP.
 */
class ReportService
{
    /** Сводный отчёт по направлениям за период (по дате проведения). */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $range = fn ($q, $col = 'events.starts_at') => $q->where($col, '>=', $from)->where($col, '<', $to);

        $byStatus = $range(DB::table('events'))
            ->selectRaw('direction_id, status, COUNT(*) AS cnt')
            ->groupBy('direction_id', 'status')->get()
            ->groupBy('direction_id');

        $participants = $range(DB::table('registrations')
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->leftJoin('registration_members', 'registration_members.registration_id', '=', 'registrations.id')
            ->where('registrations.status', RegistrationStatus::Confirmed->value))
            ->selectRaw('events.direction_id, COUNT(DISTINCT registrations.team_id) AS teams, COUNT(DISTINCT registration_members.user_id) AS users')
            ->groupBy('events.direction_id')->get()->keyBy('direction_id');

        $occupiedPerEvent = DB::table('events')
            ->leftJoin('registrations', function ($j) {
                $j->on('registrations.event_id', '=', 'events.id')->where('registrations.status', RegistrationStatus::Confirmed->value);
            })
            ->leftJoin('registration_members', 'registration_members.registration_id', '=', 'registrations.id')
            ->whereNotIn('events.status', [EventStatus::Draft->value, EventStatus::Cancelled->value])
            ->where('events.starts_at', '>=', $from)->where('events.starts_at', '<', $to)
            ->selectRaw('events.id, events.direction_id, events.capacity, COUNT(registration_members.id) AS occupied')
            ->groupBy('events.id', 'events.direction_id', 'events.capacity');

        $fill = DB::query()->fromSub($occupiedPerEvent, 't')
            ->selectRaw('direction_id, ROUND(AVG(occupied / capacity) * 100, 1) AS fill_percent')
            ->groupBy('direction_id')->get()->keyBy('direction_id');

        $attendance = $range(DB::table('registration_members')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->where('events.status', EventStatus::Completed->value)
            ->where('registrations.status', RegistrationStatus::Confirmed->value))
            ->selectRaw('events.direction_id, ROUND(SUM(CASE WHEN registration_members.attended = 1 THEN 1 ELSE 0 END) / COUNT(*) * 100, 1) AS attendance_percent')
            ->groupBy('events.direction_id')->get()->keyBy('direction_id');

        return Direction::orderBy('sort')->get()->map(function (Direction $d) use ($byStatus, $participants, $fill, $attendance) {
            $statuses = [];
            foreach (EventStatus::cases() as $s) {
                $statuses[$s->value] = (int) ($byStatus->get($d->id)?->firstWhere('status', $s->value)?->cnt ?? 0);
            }

            return (object) [
                'direction' => $d,
                'statuses' => $statuses,
                'total' => array_sum($statuses),
                'teams' => (int) ($participants[$d->id]->teams ?? 0),
                'users' => (int) ($participants[$d->id]->users ?? 0),
                'fill_percent' => $fill[$d->id]->fill_percent ?? null,
                'attendance_percent' => $attendance[$d->id]->attendance_percent ?? null,
            ];
        });
    }

    /** Топ-10 волонтёров по количеству посещённых мероприятий за период. */
    public function topVolunteers(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return DB::table('registration_members')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->join('users', 'users.id', '=', 'registration_members.user_id')
            ->where('events.status', EventStatus::Completed->value)
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->where('registration_members.attended', true)
            ->where('events.starts_at', '>=', $from)->where('events.starts_at', '<', $to)
            ->selectRaw('users.id, users.name, users.email, COUNT(DISTINCT events.id) AS visits')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('visits')->orderBy('users.name')
            ->limit(10)->get();
    }

    /** Строки отчёта по мероприятию: участники из снимка подтверждённых регистраций. */
    public function eventRows(Event $event): Collection
    {
        return DB::table('registration_members')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->join('teams', 'teams.id', '=', 'registrations.team_id')
            ->join('users', 'users.id', '=', 'registration_members.user_id')
            ->where('registrations.event_id', $event->id)
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->select('teams.name AS team', 'users.name AS name', 'users.email', 'users.phone', 'registration_members.attended')
            ->orderBy('teams.name')->orderBy('users.name')
            ->get();
    }

    public function eventTotals(Collection $rows, Event $event): array
    {
        $marked = $rows->whereNotNull('attended');

        return [
            'teams' => $rows->pluck('team')->unique()->count(),
            'participants' => $rows->count(),
            'attended' => $rows->where('attended', 1)->count(),
            'capacity' => $event->capacity,
            'fill_percent' => $event->capacity ? round($rows->count() / $event->capacity * 100, 1) : 0,
            'attendance_percent' => $marked->count() ? round($rows->where('attended', 1)->count() / $rows->count() * 100, 1) : null,
        ];
    }
}
