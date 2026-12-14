<?php

namespace App\Http\Controllers;

use App\Enums\JoinRequestStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Teams\TeamFilterRequest;
use App\Http\Requests\Teams\TeamRequest;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(TeamFilterRequest $request): View
    {
        $user = $request->user();
        $max = (int) config('ecocity.max_team_size');

        $query = Team::query()
            ->withCount([
                'activeMemberships as members_count',
                'registrations as confirmed_events_count' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value),
            ])
            ->with('captainMembership.user');

        if (! ($user->isAdmin() && $request->boolean('disbanded'))) {
            $query->active();
        }
        if ($q = trim((string) $request->input('q'))) {
            $query->where('name', 'like', '%'.addcslashes($q, '%_\\').'%');
        }
        if ($request->boolean('free')) {
            $query->has('activeMemberships', '<', $max);
        }

        match ($request->input('sort', 'name')) {
            '-name' => $query->orderByDesc('name'),
            'members' => $query->orderBy('members_count')->orderBy('name'),
            '-members' => $query->orderByDesc('members_count')->orderBy('name'),
            default => $query->orderBy('name'),
        };

        return view('teams.index', [
            'teams' => $query->paginate(12)->withQueryString(),
            'max' => $max,
            'myTeamId' => $user->activeMembership?->team_id,
        ]);
    }

    public function show(Request $request, Team $team): View
    {
        $this->authorize('view', $team);
        $user = $request->user();
        $isCaptain = $user->isCaptainOf($team);
        $isAdmin = $user->isAdmin();

        $team->load(['activeMemberships.user', 'captainMembership.user']);

        $registrations = $team->registrations()
            ->when(! $isAdmin, fn ($q) => $q->whereIn('status', RegistrationStatus::activeValues()))
            ->with('event')
            ->withCount('members')
            ->orderByDesc('created_at')->get();

        $myRequest = null;
        $myMembership = $user->activeMembership;
        if (! $isAdmin && ! $myMembership) {
            $myRequest = JoinRequest::where('team_id', $team->id)->where('user_id', $user->id)
                ->latest('id')->first();
        }

        $pendingRequests = $isCaptain
            ? $team->joinRequests()->where('status', JoinRequestStatus::Pending->value)->with('user')->orderBy('created_at')->get()
            : collect();
        $invites = $isCaptain ? $team->invites()->latest()->get() : collect();
        $history = $isAdmin ? $team->memberships()->with('user')->orderBy('joined_at')->get() : collect();

        return view('teams.show', [
            'team' => $team,
            'isCaptain' => $isCaptain,
            'isAdmin' => $isAdmin,
            'isMember' => $user->isMemberOf($team),
            'myMembership' => $myMembership,
            'myRequest' => $myRequest,
            'registrations' => $registrations,
            'pendingRequests' => $pendingRequests,
            'invites' => $invites,
            'history' => $history,
            'max' => (int) config('ecocity.max_team_size'),
            'newInviteUrl' => session('invite_token') ? route('invites.show', session('invite_token')) : null,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $this->authorize('create', Team::class);
        if ($team = $request->user()->currentTeam()) {
            return redirect()->route('teams.show', $team)->with('error', __('messages.already_in_team', ['team' => $team->name]));
        }

        return view('teams.form', ['team' => new Team]);
    }

    public function store(TeamRequest $request, TeamMembershipService $service): RedirectResponse
    {
        $team = $service->createTeam($request->user(), $request->validated());

        return redirect()->route('teams.show', $team)->with('success', __('flash.team_created', ['team' => $team->name]));
    }

    public function edit(Team $team): View
    {
        $this->authorize('update', $team);

        return view('teams.form', ['team' => $team]);
    }

    public function update(TeamRequest $request, Team $team, TeamMembershipService $service): RedirectResponse
    {
        $service->updateTeam($team, $request->validated(), $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('flash.team_updated'));
    }
}
