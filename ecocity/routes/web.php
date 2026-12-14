<?php

use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\EventActionController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamMembershipController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

Route::pattern('event', '[0-9]+');
Route::pattern('team', '[0-9]+');
Route::pattern('user', '[0-9]+');
Route::pattern('registration', '[0-9]+');
Route::pattern('joinRequest', '[0-9]+');
Route::pattern('invite', '[0-9]+');
Route::pattern('application', '[0-9]+');

// ---------- Публичный сайт ----------
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/about', [SiteController::class, 'about'])->name('about');
Route::get('/volunteer', [VolunteerController::class, 'show'])->name('volunteer');
Route::post('/volunteer', [VolunteerController::class, 'store'])->middleware('throttle:volunteer')->name('volunteer.store');
Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');
Route::get('/sitemap.xml', [SiteController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SiteController::class, 'robots'])->name('robots');

Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');

Route::get('/invite/{token}', [InviteController::class, 'show'])->where('token', '[A-Za-z0-9]+')->name('invites.show');

// ---------- Гости ----------
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// ---------- Авторизованные пользователи ----------
Route::middleware('auth')->group(function () {
    // GET /logout не зарегистрирован — ответ 405
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('password.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('password.update');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');

    // Команды
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');
    Route::post('/teams/{team}/leave', [TeamMembershipController::class, 'leave'])->name('teams.leave');
    Route::delete('/teams/{team}/members/{user}', [TeamMembershipController::class, 'kick'])->name('teams.kick');
    Route::put('/teams/{team}/captain', [TeamMembershipController::class, 'transferCaptain'])->name('teams.captain');

    // Заявки на вступление
    Route::post('/teams/{team}/requests', [TeamMembershipController::class, 'apply'])->name('requests.store');
    Route::delete('/requests/{joinRequest}', [TeamMembershipController::class, 'withdraw'])->name('requests.withdraw');
    Route::post('/requests/{joinRequest}/approve', [TeamMembershipController::class, 'approve'])->name('requests.approve');
    Route::post('/requests/{joinRequest}/reject', [TeamMembershipController::class, 'reject'])->name('requests.reject');

    // Приглашения
    Route::post('/teams/{team}/invites', [InviteController::class, 'store'])->name('invites.store');
    Route::delete('/invites/{invite}', [InviteController::class, 'revoke'])->name('invites.revoke');
    Route::post('/invite/{token}', [InviteController::class, 'accept'])->where('token', '[A-Za-z0-9]+')->name('invites.accept');

    // Мероприятия (администратор) — /events/new объявлен до /events/{event}, у {event} — только цифры
    Route::get('/events/new', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');
    Route::post('/events/{event}/status', [EventActionController::class, 'changeStatus'])->name('events.status');
    Route::post('/events/{event}/attendance', [EventActionController::class, 'attendance'])->name('events.attendance');

    // Регистрация команд
    Route::post('/events/{event}/registrations', [EventActionController::class, 'register'])->name('registrations.store');
    Route::post('/events/{event}/waitlist', [EventActionController::class, 'waitlist'])->name('registrations.waitlist');
    Route::delete('/registrations/{registration}', [EventActionController::class, 'cancel'])->name('registrations.cancel');
    Route::post('/registrations/{registration}/exclude', [EventActionController::class, 'exclude'])->name('registrations.exclude');

    // ---------- Администратор ----------
    Route::middleware('can:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/export.csv', [UserController::class, 'export'])->name('users.export');
        Route::post('/users/{user}/block', [UserController::class, 'block'])->name('users.block');
        Route::post('/users/{user}/unblock', [UserController::class, 'unblock'])->name('users.unblock');

        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
        Route::post('/applications/{application}/approve', [ApplicationController::class, 'approve'])->name('applications.approve');
        Route::post('/applications/{application}/reject', [ApplicationController::class, 'reject'])->name('applications.reject');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/events/{event}', [ReportController::class, 'event'])->name('reports.event');
        Route::get('/reports/events/{event}.csv', [ReportController::class, 'eventCsv'])->name('reports.event.csv');

        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
    });
});
