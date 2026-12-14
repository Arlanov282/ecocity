<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->register($request->validated());
        $request->session()->regenerate();

        // Возврат на исходно запрошенный URL (например, страницу приглашения), иначе — /teams
        return redirect()->intended(route('teams.index'))->with('success', __('flash.registered'));
    }
}
