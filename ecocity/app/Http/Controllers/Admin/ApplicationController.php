<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VolunteerApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterRequest;
use App\Http\Requests\Admin\RejectApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\VolunteerApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(FilterRequest $request): View
    {
        $status = VolunteerApplicationStatus::tryFrom((string) $request->input('status', 'pending')) ?? VolunteerApplicationStatus::Pending;
        $query = VolunteerApplication::query()->with('direction')->where('status', $status->value);

        if ($q = trim((string) $request->input('q'))) {
            $like = '%'.addcslashes(mb_strtolower($q), '%_\\').'%';
            $query->where(fn ($w) => $w->where('full_name', 'like', $like)->orWhere('email', 'like', $like));
        }
        // По умолчанию — старые первыми
        $query->orderBy('created_at')->orderBy('id');

        return view('admin.applications.index', [
            'applications' => $query->paginate(15)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(Request $request, VolunteerApplication $application): View
    {
        $this->authorize('admin');
        $application->load(['direction', 'reviewer', 'user']);

        return view('admin.applications.show', ['application' => $application]);
    }

    public function approve(Request $request, VolunteerApplication $application, VolunteerApplicationService $service): RedirectResponse
    {
        $this->authorize('admin');
        $result = $service->approve($application, $request->user());

        return redirect()->route('applications.show', $application)
            ->with('success', __('messages.volunteer_approved', ['id' => $application->id, 'email' => $result['user']->email]))
            ->with('warnings', $result['warnings'])
            ->with('notes', $result['notes']);
    }

    public function reject(RejectApplicationRequest $request, VolunteerApplication $application, VolunteerApplicationService $service): RedirectResponse
    {
        $service->reject($application, $request->user(), $request->validated('reason'));

        return redirect()->route('applications.show', $application)->with('success', __('messages.volunteer_rejected', ['id' => $application->id]));
    }
}
