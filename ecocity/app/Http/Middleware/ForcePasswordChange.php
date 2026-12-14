<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** До смены временного пароля доступны только страница смены пароля и выход. */
class ForcePasswordChange
{
    private const ALLOWED = ['password.edit', 'password.update', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->must_change_password && ! $request->routeIs(...self::ALLOWED)) {
            return redirect()->route('password.edit')->with('warning', __('flash.must_change_password'));
        }

        return $next($request);
    }
}
