<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\Events\AttendanceRequest;
use App\Http\Requests\Events\ChangeStatusRequest;
use App\Http\Requests\Events\ExcludeRegistrationRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Team;
use App\Services\AttendanceService;
use App\Services\EventRegistrationService;
use App\Services\EventStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Действия на странице мероприятия: смена статуса, регистрация команд, лист ожидания, присутствие. */
class EventActionController extends Controller
{
    public function changeStatus(ChangeStatusRequest $request, Event $event, EventStatusService $service): RedirectResponse
    {
        $to = EventStatus::from($request->validated('status'));
        $service->transition($event, $to, $request->user(), $request->validated('comment'));

        return redirect()->route('events.show', $event)->with('success', __('flash.status_changed', ['status' => $to->label()]));
    }

    public function register(Request $request, Event $event, EventRegistrationService $service): RedirectResponse
    {
        $team = $this->captainTeam($request);
        $service->register($team, $event, $request->user());

        return redirect()->route('events.show', $event)->with('success', __('flash.registration_confirmed'));
    }

    public function waitlist(Request $request, Event $event, EventRegistrationService $service): RedirectResponse
    {
        $team = $this->captainTeam($request);
        $registration = $service->joinWaitlist($team, $event, $request->user());

        return redirect()->route('events.show', $event)->with('success', __('flash.waitlist_joined', ['position' => $service->waitlistPosition($registration)]));
    }

    public function cancel(Request $request, Registration $registration, EventRegistrationService $service): RedirectResponse
    {
        $this->authorize('cancel', $registration);
        $wasWaitlist = $registration->status === RegistrationStatus::Waitlist;
        $service->cancelByCaptain($registration, $request->user());

        return redirect()->route('events.show', $registration->event_id)->with('success', __($wasWaitlist ? 'flash.waitlist_left' : 'flash.registration_cancelled'));
    }

    public function exclude(ExcludeRegistrationRequest $request, Registration $registration, EventRegistrationService $service): RedirectResponse
    {
        $service->excludeByAdmin($registration, $request->user(), $request->validated('reason'));

        return redirect()->route('events.show', $registration->event_id)->with('success', __('flash.registration_excluded'));
    }

    public function attendance(AttendanceRequest $request, Event $event, AttendanceService $service): RedirectResponse
    {
        $service->save($event, $request->validated('attended') ?? [], $request->user());

        return redirect()->route('events.show', $event)->with('success', __('flash.attendance_saved'));
    }

    /** Команда, капитаном которой является текущий пользователь (проверка через политику). */
    private function captainTeam(Request $request): Team
    {
        $team = $request->user()->currentTeam();
        if (! $team) {
            throw new BusinessRuleException('Чтобы зарегистрироваться на мероприятие, создайте команду или вступите в неё.');
        }
        $this->authorize('register', $team);

        return $team;
    }
}
