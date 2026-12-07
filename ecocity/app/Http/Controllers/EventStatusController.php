<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\EventStatusRequest;
use App\Models\Event;
use App\Services\EventStatusService;

class EventStatusController extends Controller
{
    public function store(EventStatusRequest $request, Event $event, EventStatusService $service)
    {
        $to = EventStatus::from($request->validated('status'));
        $service->transition($event, $to, $request->user(), $request->validated('comment'));

        return redirect()->route('events.show', $event)->with('success', __('messages.ok.status_changed', ['status' => $to->label()]));
    }
}
