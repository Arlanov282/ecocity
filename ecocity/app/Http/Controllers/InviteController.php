<?php

namespace App\Http\Controllers;

use App\Models\Invite;
use App\Models\Team;
use App\Services\InviteService;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class InviteController extends Controller
{
    public function __construct(private InviteService $invites) {}

    public function store(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);
        [, $token] = $this->invites->create($team, $request->user());

        // Полная ссылка показывается капитану только один раз — сразу после создания
        return redirect()->route('teams.show', $team)->with('invite_token', $token)->with('success', __('flash.invite_created'));
    }

    public function revoke(Request $request, Invite $invite): RedirectResponse
    {
        $this->authorize('revoke', $invite);
        $this->invites->revoke($invite, $request->user());

        return back()->with('success', __('flash.invite_revoked'));
    }

    public function show(Request $request, string $token): View|Response
    {
        $this->authorize('accept', Invite::class);
        $invite = $this->invites->findUsable($token);
        if (! $invite) {
            return $this->invalid();
        }

        if (! $request->user()) {
            // После входа или регистрации пользователь вернётся на эту страницу
            $request->session()->put('url.intended', $request->url());
        }

        $team = $invite->team->loadCount('activeMemberships')->load('captainMembership.user');

        return view('invites.show', ['invite' => $invite, 'team' => $team, 'token' => $token]);
    }

    public function accept(Request $request, string $token, TeamMembershipService $service): RedirectResponse|Response
    {
        $this->authorize('accept', Invite::class);
        $invite = $this->invites->findUsable($token);
        if (! $invite) {
            return $this->invalid();
        }
        $team = $service->joinByInvite($invite, $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('flash.invite_accepted', ['team' => $team->name]));
    }

    /** Недействительный, просроченный, отозванный или исчерпанный токен — одно сообщение и код 404. */
    private function invalid(): Response
    {
        return response()->view('invites.invalid', [], 404);
    }
}
