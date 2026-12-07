<?php

namespace App\Http\Controllers;

use App\Enums\JoinRequestStatus;
use App\Http\Requests\ListFilterRequest;
use App\Http\Requests\TeamRequest;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Services\TeamMembershipService;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index(ListFilterRequest $request)
    {
        $user = $request->user();
        $f = $request->filters();

        $query = Team::query()
            ->with('captainMembership.user')
            ->withCount([
                'activeMembers as members_count',
                'confirmedRegistrations as events_count',
            ]);

        if (! ($user->isAdmin() && ! empty($f['disbanded']))) {
            $query->whereNull('disbanded_at');
        }
        if (isset($f['q'])) {
            $query->where('name', 'like', '%'.addcslashes($f['q'], '%_\\').'%');
        }
        if (! empty($f['free'])) {
            $query->whereRaw('(select count(*) from team_members tm where tm.team_id = teams.id and tm.left_at is null) < ?', [(int) config('ecocity.max_team_size')]);
        }

        $dir = ($f['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        match ($f['sort'] ?? 'name') {
            'members' => $query->orderBy('members_count', $dir)->orderBy('name'),
            default => $query->orderBy('name', $dir),
        };

        return view('teams.index', ['teams' => $query->paginate(12)->withQueryString(), 'filters' => $f]);
    }

    public function show(Request $request, Team $team)
    {
        $this->authorize('view', $team);
        $user = $request->user();
        $isCaptain = $user->isCaptainOf($team);

        $team->load(['captainMembership.user', 'activeMembers.user']);
        $registrations = $team->registrations()->with('event')
            ->when(! $user->isAdmin(), fn ($q) => $q->whereIn('status', ['confirmed', 'waitlist']))
            ->orderByDesc('id')->get();

        $data = [
            'team' => $team,
            'isCaptain' => $isCaptain,
            'registrations' => $registrations,
            'myRequest' => TeamJoinRequest::where('team_id', $team->id)->where('user_id', $user->id)
                ->where('status', JoinRequestStatus::Pending->value)->first(),
            'pendingRequests' => collect(),
            'invites' => collect(),
            'history' => collect(),
        ];
        if ($isCaptain) {
            $data['pendingRequests'] = $team->joinRequests()->with('user')->where('status', 'pending')->orderBy('created_at')->get();
            $data['invites'] = $team->invites()->orderByDesc('id')->get();
        }
        if ($user->isAdmin()) {
            $data['history'] = $team->memberships()->with('user')->orderBy('joined_at')->get();
        }

        return view('teams.show', $data);
    }

    public function create(Request $request)
    {
        $this->authorize('create', Team::class);
        if ($membership = $request->user()->activeMembership) {
            return redirect()->route('teams.show', $membership->team_id)
                ->with('error', __('messages.already_in_team', ['team' => $membership->team->name]));
        }

        return view('teams.form', ['team' => new Team]);
    }

    public function store(TeamRequest $request, TeamMembershipService $service)
    {
        $team = $service->createTeam($request->user(), $request->validated());

        return redirect()->route('teams.show', $team)->with('success', __('messages.ok.team_created'));
    }

    public function edit(Team $team)
    {
        $this->authorize('update', $team);

        return view('teams.form', ['team' => $team]);
    }

    public function update(TeamRequest $request, Team $team, TeamMembershipService $service)
    {
        $service->updateTeam($team, $request->validated(), $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('messages.ok.team_updated'));
    }
}
