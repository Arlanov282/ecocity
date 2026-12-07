<?php

namespace App\Http\Controllers;

use App\Http\Requests\RejectJoinRequest;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Services\TeamMembershipService;
use Illuminate\Http\Request;

class JoinRequestController extends Controller
{
    public function store(Request $request, Team $team, TeamMembershipService $service)
    {
        $this->authorize('apply', $team);
        $service->apply($request->user(), $team);

        return redirect()->route('teams.show', $team)->with('success', __('messages.ok.request_sent'));
    }

    public function withdraw(Request $request, TeamJoinRequest $joinRequest, TeamMembershipService $service)
    {
        $this->authorize('withdraw', $joinRequest);
        $service->withdraw($joinRequest, $request->user());

        return redirect()->route('teams.show', $joinRequest->team_id)->with('success', __('messages.ok.request_withdrawn'));
    }

    public function approve(Request $request, TeamJoinRequest $joinRequest, TeamMembershipService $service)
    {
        $this->authorize('decide', $joinRequest);
        $service->approve($joinRequest, $request->user());

        return redirect()->route('teams.show', $joinRequest->team_id)->with('success', __('messages.ok.request_approved'));
    }

    public function reject(RejectJoinRequest $request, TeamJoinRequest $joinRequest, TeamMembershipService $service)
    {
        $this->authorize('decide', $joinRequest);
        $service->reject($joinRequest, $request->user(), $request->validated('comment'));

        return redirect()->route('teams.show', $joinRequest->team_id)->with('success', __('messages.ok.request_rejected'));
    }
}
