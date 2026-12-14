<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterRequest;
use App\Models\Event;
use App\Services\ReportService;
use App\Support\Csv;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(FilterRequest $request, ReportService $reports): View
    {
        $tz = LocalTime::tz();
        $fromInput = $request->input('from') ?: CarbonImmutable::now($tz)->subMonths(3)->format('Y-m-d');
        $toInput = $request->input('to') ?: CarbonImmutable::now($tz)->addMonths(3)->format('Y-m-d');
        $from = CarbonImmutable::parse($fromInput, $tz)->startOfDay()->utc();
        $to = CarbonImmutable::parse($toInput, $tz)->addDay()->startOfDay()->utc();

        return view('admin.reports.index', [
            'from' => $fromInput,
            'to' => $toInput,
            'summary' => $reports->summary($from, $to),
            'top' => $reports->topVolunteers($from, $to),
            'events' => Event::where('status', '!=', 'draft')->where('starts_at', '>=', $from)->where('starts_at', '<', $to)
                ->orderByDesc('starts_at')->get(['id', 'title', 'starts_at', 'status']),
        ]);
    }

    public function event(Request $request, Event $event, ReportService $reports): View
    {
        $this->authorize('admin');
        $rows = $reports->eventRows($event);

        return view('admin.reports.event', [
            'event' => $event->load('direction'),
            'rows' => $rows,
            'totals' => $reports->eventTotals($rows, $event),
        ]);
    }

    public function eventCsv(Request $request, Event $event, ReportService $reports): StreamedResponse
    {
        $this->authorize('admin');
        $rows = $reports->eventRows($event);

        return Csv::download('event-'.$event->id.'.csv',
            ['Мероприятие', 'Дата', 'Команда', 'Участник', 'Email', 'Телефон', 'Присутствие'],
            $rows->map(fn ($r) => [
                $event->title,
                LocalTime::format($event->starts_at),
                $r->team,
                $r->name,
                $r->email,
                fmt_phone($r->phone),
                $r->attended === null ? 'Не отмечено' : ($r->attended ? 'Присутствовал' : 'Отсутствовал'),
            ]),
        );
    }
}
