<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->attempt($request->input('email'), $request->input('password'), $request->boolean('remember'), $request->ip());
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('success', __('flash.logged_in'));
    }

    public function destroy(Request $request, AuthService $auth): RedirectResponse
    {
        $auth->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', __('flash.logged_out'));
    }
}
