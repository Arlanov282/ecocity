<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\RegistrationMember;
use App\Services\AuditLogger;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load(['activeMembership.team', 'volunteerApplication.direction']);

        // «Мои мероприятия»: только мероприятия, в снимок подтверждённой регистрации которых пользователь лично входит
        $participation = RegistrationMember::query()
            ->select('registration_members.*')
            ->join('registrations', 'registrations.id', '=', 'registration_members.registration_id')
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->where('registration_members.user_id', $user->id)
            ->where('registrations.status', RegistrationStatus::Confirmed->value)
            ->with(['registration.event.direction', 'registration.team'])
            ->orderBy('events.starts_at')
            ->get();

        $upcoming = $participation->filter(fn ($m) => in_array($m->registration->event->status, [EventStatus::Open, EventStatus::Closed], true)
            && $m->registration->event->ends_at->isFuture());
        $history = $participation->filter(fn ($m) => $m->registration->event->status === EventStatus::Completed)->sortByDesc(fn ($m) => $m->registration->event->starts_at);

        return view('profile.show', compact('user', 'upcoming', 'history'));
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $before = $user->only(['name', 'phone', 'email']);
        $user->fill($request->validated());
        $user->save();
        [$old, $new] = $audit->diff($before, $user->only(['name', 'phone', 'email']));
        if ($new) {
            $audit->log('profile.updated', $user, $old, $new, $user);
        }

        return redirect()->route('profile')->with('success', __('flash.profile_updated'));
    }

    public function editPassword(): View
    {
        return view('profile.password');
    }

    public function updatePassword(UpdatePasswordRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->changePassword($request->user(), $request->input('password'));

        return redirect()->route('profile')->with('success', __('flash.password_updated'));
    }
}
