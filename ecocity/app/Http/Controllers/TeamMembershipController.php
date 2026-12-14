<?php

namespace App\Http\Controllers;

use App\Http\Requests\Teams\RejectJoinRequestRequest;
use App\Http\Requests\Teams\TransferCaptainRequest;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Заявки на вступление, выход, исключение и передача капитанства. */
class TeamMembershipController extends Controller
{
    public function __construct(private TeamMembershipService $service) {}

    public function apply(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('apply', $team);
        $this->service->apply($request->user(), $team);

        return back()->with('success', __('flash.request_sent', ['team' => $team->name]));
    }

    public function withdraw(Request $request, JoinRequest $joinRequest): RedirectResponse
    {
        $this->authorize('withdraw', $joinRequest);
        $this->service->withdraw($joinRequest, $request->user());

        return back()->with('success', __('flash.request_withdrawn'));
    }

    public function approve(Request $request, JoinRequest $joinRequest): RedirectResponse
    {
        $this->authorize('decide', $joinRequest);
        $this->service->approve($joinRequest, $request->user());

        return back()->with('success', __('flash.request_approved'));
    }

    public function reject(RejectJoinRequestRequest $request, JoinRequest $joinRequest): RedirectResponse
    {
        $this->service->reject($joinRequest, $request->user(), $request->validated('comment'));

        return back()->with('success', __('flash.request_rejected'));
    }

    public function leave(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('leave', $team);
        $disbanded = $this->service->leave($request->user());

        return redirect()->route('teams.index')->with('success', __($disbanded ? 'flash.team_disbanded' : 'flash.team_left'));
    }

    public function kick(Request $request, Team $team, User $user): RedirectResponse
    {
        $this->authorize('manage', $team);
        $this->service->kick($team, $user, $request->user());

        return back()->with('success', __('flash.member_kicked'));
    }

    public function transferCaptain(TransferCaptainRequest $request, Team $team): RedirectResponse
    {
        $this->service->transferCaptain($team, $request->user(), User::findOrFail($request->validated('user_id')));

        return back()->with('success', __('flash.captain_transferred'));
    }
}
