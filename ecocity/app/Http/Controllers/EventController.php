<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\EventRequest;
use App\Http\Requests\ListFilterRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\AttendanceService;
use App\Services\EventService;
use App\Support\DateTimeHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class EventController extends Controller
{
    public function index(ListFilterRequest $request)
    {
        $user = $request->user();
        $f = $request->filters();

        $query = Event::query()->with('direction')->withSeats()->visibleFor($user);

        if (isset($f['direction'])) {
            $query->where('direction_id', (int) $f['direction']);
        }
        if (isset($f['status']) && in_array($f['status'], EventStatus::values(), true)) {
            $query->where('status', $f['status']);
        }
        if ($from = DateTimeHelper::dayStart($f['from'] ?? null)) {
            $query->where('starts_at', '>=', $from);
        }
        if ($to = DateTimeHelper::dayEnd($f['to'] ?? null)) {
            $query->where('starts_at', '<=', $to);
        }
        if (isset($f['q'])) {
            $q = '%'.addcslashes($f['q'], '%_\\').'%';
            $query->where(fn ($w) => $w->where('title', 'like', $q)->orWhere('address', 'like', $q));
        }

        // Свободные места = лимит − люди в подтверждённых регистрациях (подзапрос).
        $occupiedSql = '(select count(*) from registration_members rm join event_registrations r on r.id = rm.event_registration_id where r.event_id = events.id and r.status = \'confirmed\')';
        if (! empty($f['free'])) {
            $query->whereRaw("events.capacity > {$occupiedSql}");
        }

        if (($f['sort'] ?? 'date') === 'free') {
            $query->orderByRaw("(events.capacity - {$occupiedSql}) ".(($f['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc'))
                ->orderBy('starts_at');
        } else {
            // Ближайшие предстоящие сначала, затем прошедшие в обратном порядке.
            $query->orderByRaw('CASE WHEN events.starts_at >= ? THEN 0 ELSE 1 END', [now()])
                ->orderByRaw('CASE WHEN events.starts_at >= ? THEN events.starts_at END ASC', [now()])
                ->orderByRaw('CASE WHEN events.starts_at < ? THEN events.starts_at END DESC', [now()]);
        }

        $events = $query->paginate(9)->withQueryString();

        // Статус регистрации команды капитана — один запрос на страницу.
        $teamStatuses = collect();
        $membership = $user?->activeMembership;
        if ($membership && $membership->is_captain) {
            $teamStatuses = EventRegistration::where('team_id', $membership->team_id)
                ->whereIn('event_id', $events->pluck('id'))
                ->orderByDesc('id')->get()->unique('event_id')->keyBy('event_id');
        }

        return view('events.index', [
            'events' => $events,
            'directions' => Direction::orderBy('sort')->get(),
            'statuses' => $user?->isAdmin() ? EventStatus::cases() : array_filter(EventStatus::cases(), fn ($s) => $s !== EventStatus::Draft),
            'filters' => $f,
            'teamStatuses' => $teamStatuses,
        ]);
    }

    public function show(Request $request, Event $event)
    {
        $this->authorize('view', $event);
        $user = $request->user();

        $event->load('direction')->loadCount([
            'registrationMembers as occupied_seats' => fn ($q) => $q->where('event_registrations.status', 'confirmed'),
            'registrations as waitlist_count' => fn ($q) => $q->where('status', 'waitlist'),
        ]);

        $confirmed = $event->registrations()->with('team')->withCount('members')
            ->where('status', RegistrationStatus::Confirmed->value)->orderBy('confirmed_at')->get();

        $membership = $user?->activeMembership;
        $teamRegistration = null;
        $inSnapshot = false;
        if ($membership) {
            $teamRegistration = EventRegistration::where('event_id', $event->id)->where('team_id', $membership->team_id)
                ->orderByRaw("CASE WHEN status IN ('confirmed','waitlist') THEN 0 ELSE 1 END")->orderByDesc('id')->first();
            $inSnapshot = $teamRegistration && $teamRegistration->members()->where('user_id', $user->id)->exists();
        }

        $admin = null;
        // Блок управления — для администратора, когда модуль управления мероприятиями подключён.
        if ($user?->isAdmin() && Route::has('events.edit')) {
            $admin = [
                'registrations' => $event->registrations()->with(['team', 'members.user'])
                    ->orderByRaw("CASE status WHEN 'confirmed' THEN 0 WHEN 'waitlist' THEN 1 ELSE 2 END")->orderBy('waitlisted_at')->orderBy('id')->get(),
                'history' => $event->statusHistories()->with('user')->get(),
                'transitions' => $event->status->allowedTransitions(),
                'canEditAttendance' => app(AttendanceService::class)->canEdit($event),
            ];
        }

        return view('events.show', compact('event', 'confirmed', 'membership', 'teamRegistration', 'inSnapshot', 'admin'));
    }

    public function create()
    {
        $this->authorize('create', Event::class);

        return view('events.form', ['event' => new Event(['capacity' => 20]), 'directions' => Direction::orderBy('sort')->get()]);
    }

    public function store(EventRequest $request, EventService $service)
    {
        $event = $service->create($request->eventData(), $request->file('image'), $request->user());

        return redirect()->route('events.show', $event)->with('success', __('messages.ok.event_created'));
    }

    public function edit(Event $event)
    {
        $this->authorize('update', $event);

        return view('events.form', ['event' => $event, 'directions' => Direction::orderBy('sort')->get()]);
    }

    public function update(EventRequest $request, Event $event, EventService $service)
    {
        $service->update($event, $request->eventData(), (int) $request->validated('version'),
            $request->file('image'), $request->boolean('remove_image'), $request->user());

        return redirect()->route('events.show', $event)->with('success', __('messages.ok.event_updated'));
    }

    public function destroy(Request $request, Event $event, EventService $service)
    {
        $this->authorize('delete', $event);
        $service->delete($event, $request->user());

        return redirect()->route('events.index')->with('success', __('messages.ok.event_deleted'));
    }
}
