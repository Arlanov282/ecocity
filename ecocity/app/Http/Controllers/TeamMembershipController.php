<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferCaptainRequest;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamMembershipService;
use Illuminate\Http\Request;

class TeamMembershipController extends Controller
{
    public function leave(Request $request, Team $team, TeamMembershipService $service)
    {
        abort_unless($request->user()->isMemberOf($team), 403);
        $result = $service->leave($request->user());

        return redirect()->route('teams.index')
            ->with('success', $result ? __('messages.ok.left_team') : __('messages.ok.team_disbanded'));
    }

    public function kick(Request $request, Team $team, User $user, TeamMembershipService $service)
    {
        $this->authorize('kick', $team);
        $service->kick($team, $user, $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('messages.ok.member_kicked'));
    }

    public function transfer(TransferCaptainRequest $request, Team $team, TeamMembershipService $service)
    {
        $service->transferCaptain($team, $request->user(), User::findOrFail($request->validated('user_id')), $request->validated('password'));

        return redirect()->route('teams.show', $team)->with('success', __('messages.ok.captain_transferred'));
    }
}
