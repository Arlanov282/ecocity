<?php

namespace App\Http\Controllers;

use App\Http\Requests\VolunteerApplicationRequest;
use App\Models\Direction;
use App\Services\VolunteerApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VolunteerController extends Controller
{
    public function show(): View
    {
        return view('site.volunteer', ['directions' => Direction::orderBy('sort')->get()]);
    }

    public function store(VolunteerApplicationRequest $request, VolunteerApplicationService $service): RedirectResponse
    {
        // Ловушка для ботов: делаем вид, что заявка принята, но ничего не сохраняем
        if (filled($request->input('website'))) {
            return redirect()->route('volunteer.thanks')->with('application_number', random_int(100, 999));
        }

        $application = $service->submit($request->validated(), $request->ip());

        return redirect()->route('volunteer.thanks')->with('application_number', $application->id);
    }

    public function thanks(Request $request): View|RedirectResponse
    {
        $number = $request->session()->get('application_number');
        if (! $number) {
            return redirect()->route('volunteer');
        }

        return view('site.volunteer-thanks', ['number' => $number]);
    }
}
