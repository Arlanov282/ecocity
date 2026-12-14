<?php

use App\Exceptions\BusinessRuleException;
use App\Http\Middleware\EnsureUserNotBlocked;
use App\Http\Middleware\ForcePasswordChange;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [
            EnsureUserNotBlocked::class,
            ForcePasswordChange::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Отказы по бизнес-правилам — штатная ситуация, в журнал ошибок не пишутся
        $exceptions->dontReport(BusinessRuleException::class);

        // Операция запрещена бизнес-правилами: возврат с сохранёнными данными формы и причиной
        $exceptions->render(function (BusinessRuleException $e, Request $request) {
            return redirect()->back(fallback: url('/'))
                ->withInput($request->except(['password', 'password_confirmation', 'current_password', 'image']))
                ->with('error', $e->getMessage());
        });
    })->create();
