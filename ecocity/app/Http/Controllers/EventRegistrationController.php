<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpleReasonRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\Request;

class EventRegistrationController extends Controller
{
    public function store(Request $request, Event $event, EventRegistrationService $service)
    {
        $this->authorize('register', $event);
        $team = $request->user()->activeMembership->team;
        $service->register($event, $team, $request->user());

        return redirect()->route('events.show', $event)->with('success', __('messages.ok.registration_confirmed'));
    }

    public function waitlist(Request $request, Event $event, EventRegistrationService $service)
    {
        $this->authorize('register', $event);
        $team = $request->user()->activeMembership->team;
        $registration = $service->register($event, $team, $request->user(), toWaitlist: true);

        return redirect()->route('events.show', $event)->with('success', $registration->status->value === 'confirmed'
            ? __('messages.ok.registration_confirmed')
            : __('messages.ok.registration_waitlisted'));
    }

    public function destroy(Request $request, EventRegistration $registration, EventRegistrationService $service)
    {
        $this->authorize('cancel', $registration);
        $service->cancelByTeam($registration, $request->user());

        return redirect()->route('events.show', $registration->event_id)->with('success', __('messages.ok.registration_cancelled'));
    }

    public function exclude(SimpleReasonRequest $request, EventRegistration $registration, EventRegistrationService $service)
    {
        $this->authorize('exclude', $registration);
        $service->exclude($registration, $request->user(), $request->validated('reason'));

        return redirect()->route('events.show', $registration->event_id)->with('success', __('messages.ok.registration_excluded'));
    }
}
