<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Http\Requests\ListFilterRequest;
use App\Http\Requests\RejectApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\VolunteerApplicationService;
use Illuminate\Http\Request;

class VolunteerApplicationController extends Controller
{
    public function index(ListFilterRequest $request)
    {
        $f = $request->filters();
        $status = in_array($f['status'] ?? null, ApplicationStatus::values(), true) ? $f['status'] : ApplicationStatus::Pending->value;

        $query = VolunteerApplication::with(['direction', 'slots', 'reviewer'])->where('status', $status);
        if (isset($f['q'])) {
            $like = '%'.addcslashes($f['q'], '%_\\').'%';
            $query->where(fn ($w) => $w->where('full_name', 'like', $like)->orWhere('email', 'like', $like));
        }

        return view('applications.index', [
            'applications' => $query->orderBy('created_at')->orderBy('id')->paginate(15)->withQueryString(),
            'status' => $status,
            'filters' => $f,
        ]);
    }

    public function approve(Request $request, VolunteerApplication $application, VolunteerApplicationService $service)
    {
        $this->authorize('admin');
        $result = $service->approve($application, $request->user());

        $redirect = redirect()->route('applications.index')->with('success', __('messages.ok.application_approved', ['id' => $application->id]));

        return $result['warning'] ? $redirect->with('warning', $result['warning']) : $redirect;
    }

    public function reject(RejectApplicationRequest $request, VolunteerApplication $application, VolunteerApplicationService $service)
    {
        $service->reject($application, $request->user(), $request->validated('reason'));

        return redirect()->route('applications.index')->with('success', __('messages.ok.application_rejected', ['id' => $application->id]));
    }
}
