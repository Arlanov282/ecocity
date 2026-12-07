<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Отчёты (модуль G). Все показатели считаются агрегирующими SQL-запросами. */
class ReportService
{
    /** Сводный отчёт по направлениям за период (по дате проведения). */
    public function summary(?Carbon $from, ?Carbon $to): Collection
    {
        $period = function ($q, string $col = 'e.starts_at') use ($from, $to) {
            $q->when($from, fn ($q) => $q->where($col, '>=', $from))
                ->when($to, fn ($q) => $q->where($col, '<=', $to));
        };

        $statusSelects = collect(EventStatus::cases())
            ->map(fn ($s) => "SUM(CASE WHEN e.status = '{$s->value}' THEN 1 ELSE 0 END) AS cnt_{$s->value}")
            ->implode(', ');

        $base = DB::table('directions as d')
            ->leftJoin('events as e', function ($j) use ($from, $to) {
                $j->on('e.direction_id', '=', 'd.id');
                if ($from) {
                    $j->where('e.starts_at', '>=', $from);
                }
                if ($to) {
                    $j->where('e.starts_at', '<=', $to);
                }
            })
            ->groupBy('d.id', 'd.name', 'd.sort')
            ->orderBy('d.sort')
            ->selectRaw("d.id, d.name, COUNT(e.id) AS total, {$statusSelects}")
            ->get()->keyBy('id');

        $participants = DB::table('events as e')
            ->join('event_registrations as r', fn ($j) => $j->on('r.event_id', '=', 'e.id')->where('r.status', 'confirmed'))
            ->join('registration_members as rm', 'rm.event_registration_id', '=', 'r.id')
            ->tap($period)
            ->groupBy('e.direction_id')
            ->selectRaw('e.direction_id, COUNT(DISTINCT r.team_id) AS teams, COUNT(DISTINCT rm.user_id) AS participants')
            ->get()->keyBy('direction_id');

        $perEvent = DB::table('events as e')
            ->leftJoin('event_registrations as r', fn ($j) => $j->on('r.event_id', '=', 'e.id')->where('r.status', 'confirmed'))
            ->leftJoin('registration_members as rm', 'rm.event_registration_id', '=', 'r.id')
            ->whereIn('e.status', ['open', 'closed', 'completed'])
            ->tap($period)
            ->groupBy('e.id', 'e.direction_id', 'e.capacity')
            ->selectRaw('e.direction_id, COUNT(rm.id) / e.capacity AS fill');
        $fill = DB::query()->fromSub($perEvent, 'x')
            ->groupBy('x.direction_id')
            ->selectRaw('x.direction_id, ROUND(AVG(x.fill) * 100, 1) AS fill_percent')
            ->get()->keyBy('direction_id');

        $attendance = DB::table('events as e')
            ->join('event_registrations as r', fn ($j) => $j->on('r.event_id', '=', 'e.id')->where('r.status', 'confirmed'))
            ->join('registration_members as rm', 'rm.event_registration_id', '=', 'r.id')
            ->where('e.status', 'completed')
            ->tap($period)
            ->groupBy('e.direction_id')
            ->selectRaw('e.direction_id, ROUND(SUM(CASE WHEN rm.attended = 1 THEN 1 ELSE 0 END) * 100 / COUNT(rm.id), 1) AS attendance_percent')
            ->get()->keyBy('direction_id');

        return $base->map(function ($row) use ($participants, $fill, $attendance) {
            $row->teams = (int) ($participants[$row->id]->teams ?? 0);
            $row->participants = (int) ($participants[$row->id]->participants ?? 0);
            $row->fill_percent = $fill[$row->id]->fill_percent ?? null;
            $row->attendance_percent = $attendance[$row->id]->attendance_percent ?? null;

            return $row;
        })->values();
    }

    /** Топ-10 волонтёров по количеству посещённых мероприятий за период. */
    public function topVolunteers(?Carbon $from, ?Carbon $to, int $limit = 10): Collection
    {
        return DB::table('registration_members as rm')
            ->join('event_registrations as r', fn ($j) => $j->on('r.id', '=', 'rm.event_registration_id')->where('r.status', 'confirmed'))
            ->join('events as e', 'e.id', '=', 'r.event_id')
            ->join('users as u', 'u.id', '=', 'rm.user_id')
            ->where('e.status', 'completed')
            ->where('rm.attended', true)
            ->when($from, fn ($q) => $q->where('e.starts_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('e.starts_at', '<=', $to))
            ->groupBy('u.id', 'u.name', 'u.email')
            ->selectRaw('u.id, u.name, u.email, COUNT(DISTINCT e.id) AS visits')
            ->orderByDesc('visits')->orderBy('u.name')
            ->limit($limit)
            ->get();
    }

    /** Отчёт по мероприятию: участники из снимка и отметки присутствия. */
    public function eventRows(Event $event): Collection
    {
        return DB::table('registration_members as rm')
            ->join('event_registrations as r', 'r.id', '=', 'rm.event_registration_id')
            ->join('teams as t', 't.id', '=', 'r.team_id')
            ->join('users as u', 'u.id', '=', 'rm.user_id')
            ->where('r.event_id', $event->id)
            ->where('r.status', 'confirmed')
            ->orderBy('t.name')->orderBy('u.name')
            ->select('t.name as team', 'u.name', 'u.email', 'u.phone', 'rm.attended')
            ->get();
    }
}
