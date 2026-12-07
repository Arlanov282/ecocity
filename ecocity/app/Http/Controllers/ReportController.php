<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListFilterRequest;
use App\Models\Event;
use App\Services\CsvExporter;
use App\Services\ReportService;
use App\Support\DateTimeHelper;

class ReportController extends Controller
{
    public function index(ListFilterRequest $request, ReportService $reports)
    {
        $f = $request->filters();
        $from = DateTimeHelper::dayStart($f['from'] ?? null);
        $to = DateTimeHelper::dayEnd($f['to'] ?? null);

        return view('reports.index', [
            'summary' => $reports->summary($from, $to),
            'top' => $reports->topVolunteers($from, $to),
            'events' => Event::orderByDesc('starts_at')->get(['id', 'title', 'starts_at', 'status']),
            'filters' => $f,
        ]);
    }

    public function event(Event $event, ReportService $reports)
    {
        $rows = $reports->eventRows($event);

        return view('reports.event', [
            'event' => $event->load('direction'),
            'rows' => $rows,
            'teams' => $rows->groupBy('team'),
        ]);
    }

    public function eventCsv(Event $event, ReportService $reports, CsvExporter $csv)
    {
        $rows = $reports->eventRows($event)->map(fn ($r) => [
            $r->team, $r->name, $r->email, fmt_phone($r->phone),
            $r->attended === null ? 'Не отмечено' : ($r->attended ? 'Присутствовал' : 'Отсутствовал'),
        ]);

        return $csv->download("event-{$event->id}.csv", ['Команда', 'Участник', 'Email', 'Телефон', 'Присутствие'], $rows);
    }
}
