<?php

namespace App\Providers;

use App\Enums\VolunteerApplicationStatus;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        // Ограничение частоты отправки заявок волонтёра с одного IP (значение читается из config при каждом запросе)
        RateLimiter::for('volunteer', fn (Request $request) => Limit::perHour((int) config('ecocity.volunteer_form_rate_limit'))->by('volunteer|'.$request->ip()));

        Paginator::defaultView('partials.pagination');

        // Счётчики в шапке: непрочитанные уведомления и заявки волонтёров на рассмотрении
        View::composer('layouts.header', function ($view) {
            $user = auth()->user();
            $view->with('unreadCount', $user ? $user->unreadNotifications()->count() : 0);
            $view->with('pendingApplications', $user?->isAdmin()
                ? VolunteerApplication::where('status', VolunteerApplicationStatus::Pending->value)->count()
                : 0);
            $view->with('headerTeam', $user && ! $user->isAdmin() ? $user->activeMembership?->team_id : null);
        });
    }
}
