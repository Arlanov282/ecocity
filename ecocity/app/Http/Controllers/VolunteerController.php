<?php

namespace App\Http\Controllers;

use App\Http\Requests\VolunteerApplicationRequest;
use App\Models\Direction;
use App\Services\VolunteerApplicationService;
use Illuminate\Support\Facades\RateLimiter;

class VolunteerController extends Controller
{
    public function show()
    {
        return view('volunteer.show', ['directions' => Direction::orderBy('sort')->get()]);
    }

    public function store(VolunteerApplicationRequest $request, VolunteerApplicationService $service)
    {
        // Ловушка для ботов: делаем вид, что заявка принята, но ничего не сохраняем.
        if ($request->isHoneypotFilled()) {
            return redirect()->route('volunteer.thanks')->with('application_id', random_int(1000, 9999));
        }

        $key = 'volunteer-form|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, (int) config('ecocity.volunteer_form_rate_limit'))) {
            abort(429);
        }

        $application = $service->submit($request->contactData(), $request->ip());
        RateLimiter::hit($key, 3600);

        return redirect()->route('volunteer.thanks')->with('application_id', $application->id);
    }

    public function thanks()
    {
        $id = session('application_id');
        if (! $id) {
            return redirect()->route('volunteer');
        }

        return view('volunteer.thanks', ['id' => $id]);
    }
}
