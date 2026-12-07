<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidInviteException;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Services\InviteService;
use App\Services\TeamMembershipService;
use Illuminate\Http\Request;

class InviteController extends Controller
{
    public function store(Request $request, Team $team, InviteService $service)
    {
        $this->authorize('manage', $team);
        [, $token] = $service->create($team, $request->user());

        // Полная ссылка показывается капитану только один раз.
        return redirect()->route('teams.show', $team)
            ->with('success', __('messages.ok.invite_created'))
            ->with('invite_link', route('invites.show', $token));
    }

    public function revoke(Request $request, TeamInvite $invite, InviteService $service)
    {
        $this->authorize('revoke', $invite);
        $service->revoke($invite, $request->user());

        return redirect()->route('teams.show', $invite->team_id)->with('success', __('messages.ok.invite_revoked'));
    }

    public function show(Request $request, string $token, InviteService $service)
    {
        $user = $request->user();
        if ($user?->isAdmin()) {
            abort(403);
        }
        $invite = $service->find($token) ?? throw new InvalidInviteException;

        if (! $user) {
            // После входа или регистрации пользователь вернётся на эту страницу.
            $request->session()->put('url.intended', $request->fullUrl());
        }

        $team = $invite->team->loadCount('activeMembers')->load('captainMembership.user');

        return view('invites.show', ['invite' => $invite, 'team' => $team, 'token' => $token]);
    }

    public function accept(Request $request, string $token, InviteService $service, TeamMembershipService $teams)
    {
        $this->authorize('accept', TeamInvite::class);
        $invite = $service->find($token) ?? throw new InvalidInviteException;
        $team = $teams->joinByInvite($invite, $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('messages.ok.joined_team', ['team' => $team->name]));
    }
}
