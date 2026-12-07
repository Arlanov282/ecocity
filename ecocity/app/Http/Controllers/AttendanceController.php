<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use App\Models\Event;
use App\Services\AttendanceService;

class AttendanceController extends Controller
{
    public function store(AttendanceRequest $request, Event $event, AttendanceService $service)
    {
        $service->save($event, $request->validated('present') ?? [], $request->user());

        return redirect()->route('events.show', $event)->with('success', __('messages.ok.attendance_saved'));
    }
}
