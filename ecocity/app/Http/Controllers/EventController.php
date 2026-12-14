<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Events\EventFilterRequest;
use App\Http\Requests\Events\EventRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Models\Registration;
use App\Services\AttendanceService;
use App\Services\EventRegistrationService;
use App\Services\EventService;
use App\Services\EventStatusService;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(EventFilterRequest $request): View
    {
        $user = $request->user();
        $query = Event::query()->withSeats()->with('direction')->visibleTo($user);

        if ($slug = $request->input('direction')) {
            $query->whereHas('direction', fn ($q) => $q->where('slug', $slug));
        }
        if ($status = $request->input('status')) {
            $query->where('events.status', $status);
        }
        if ($from = $request->input('from')) {
            $query->where('events.starts_at', '>=', CarbonImmutable::parse($from, LocalTime::tz())->startOfDay()->utc());
        }
        if ($to = $request->input('to')) {
            $query->where('events.starts_at', '<', CarbonImmutable::parse($to, LocalTime::tz())->addDay()->startOfDay()->utc());
        }
        if ($q = trim((string) $request->input('q'))) {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('events.title', 'like', $like)->orWhere('events.address', 'like', $like));
        }
        if ($request->boolean('free')) {
            $query->whereRaw('events.capacity > COALESCE(seats.occupied, 0)');
        }

        if ($request->input('sort') === 'free') {
            $query->orderByDesc('free_seats')->orderBy('events.starts_at');
        } else {
            // Ближайшие предстоящие сначала, затем прошедшие в обратном порядке
            $now = now()->format('Y-m-d H:i:s');
            $query->orderByRaw('CASE WHEN events.starts_at >= ? THEN 0 ELSE 1 END', [$now])
                ->orderByRaw('CASE WHEN events.starts_at >= ? THEN events.starts_at END ASC', [$now])
                ->orderByDesc('events.starts_at');
        }

        $events = $query->paginate(9)->withQueryString();

        // Статус регистрации команды капитана — одним запросом для всей страницы
        $teamRegistrations = collect();
        $captainTeam = $user && ! $user->isAdmin() && $user->activeMembership?->is_captain ? $user->activeMembership->team_id : null;
        if ($captainTeam) {
            $teamRegistrations = Registration::where('team_id', $captainTeam)
                ->whereIn('event_id', $events->pluck('id'))
                ->orderByDesc('id')->get()->unique('event_id')->keyBy('event_id');
        }

        return view('events.index', [
            'events' => $events,
            'directions' => Direction::orderBy('sort')->get(),
            'statuses' => $user?->isAdmin() ? EventStatus::cases() : array_filter(EventStatus::cases(), fn ($s) => $s !== EventStatus::Draft),
            'teamRegistrations' => $teamRegistrations,
        ]);
    }

    public function show(Request $request, Event $event, EventRegistrationService $registrations, EventStatusService $statuses, AttendanceService $attendance): View
    {
        $user = $request->user();
        if (Gate::denies('view', $event)) {
            abort(404); // черновик для не администратора — 404
        }
        $event->load('direction');
        $isAdmin = $user?->isAdmin() ?? false;

        $confirmed = $event->registrations()->where('status', RegistrationStatus::Confirmed->value)
            ->with('team')->withCount('members')->orderBy('confirmed_at')->get();
        $waitlistLength = $event->registrations()->where('status', RegistrationStatus::Waitlist->value)->count();

        // Состояние для пользователя в команде
        $membership = $user && ! $isAdmin ? $user->activeMembership()->with('team')->first() : null;
        $team = $membership?->team;
        $myRegistration = null;
        $myPosition = null;
        $iAmIncluded = false;
        if ($team) {
            $myRegistration = Registration::where('team_id', $team->id)->where('event_id', $event->id)->latest('id')->first();
            if ($myRegistration) {
                $myPosition = $registrations->waitlistPosition($myRegistration);
                $iAmIncluded = $myRegistration->members()->where('user_id', $user->id)->exists();
            }
        }
        $teamSize = $team ? $team->activeMemberships()->count() : 0;

        $admin = [];
        if ($isAdmin) {
            $admin = [
                'transitions' => $statuses->availableTransitions($event),
                'allRegistrations' => $event->registrations()->with(['team', 'members.user', 'canceller'])
                    ->orderByRaw("FIELD(status, 'confirmed', 'waitlist') = 0")->orderBy('waitlisted_at')->orderBy('id')->get(),
                'history' => $event->statusChanges()->with('user')->get(),
                'canEditAttendance' => $attendance->canEdit($event),
            ];
        }

        return view('events.show', array_merge([
            'event' => $event,
            'occupied' => $event->occupiedSeats(),
            'free' => $event->freeSeats(),
            'confirmed' => $confirmed,
            'waitlistLength' => $waitlistLength,
            'membership' => $membership,
            'team' => $team,
            'teamSize' => $teamSize,
            'myRegistration' => $myRegistration,
            'myPosition' => $myPosition,
            'iAmIncluded' => $iAmIncluded,
            'isAdmin' => $isAdmin,
        ], $admin));
    }

    public function create(): View
    {
        $this->authorize('create', Event::class);

        return view('events.form', ['event' => new Event, 'directions' => Direction::orderBy('sort')->get()]);
    }

    public function store(EventRequest $request, EventService $service): RedirectResponse
    {
        $event = $service->create($request->validated(), $request->file('image'), $request->user());

        return redirect()->route('events.show', $event)->with('success', __('flash.event_created'));
    }

    public function edit(Event $event): View
    {
        $this->authorize('update', $event);

        return view('events.form', ['event' => $event, 'directions' => Direction::orderBy('sort')->get()]);
    }

    public function update(EventRequest $request, Event $event, EventService $service): RedirectResponse
    {
        $service->update($event, $request->validated(), (int) $request->input('version'), $request->file('image'), $request->boolean('remove_image'), $request->user());

        return redirect()->route('events.show', $event)->with('success', __('flash.event_updated'));
    }

    public function destroy(Request $request, Event $event, EventService $service): RedirectResponse
    {
        $this->authorize('delete', $event);
        $service->delete($event, $request->user());

        return redirect()->route('events.index')->with('success', __('flash.event_deleted'));
    }
}
