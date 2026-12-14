<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::pattern('event', '[0-9]+');
Route::pattern('team', '[0-9]+');
Route::pattern('user', '[0-9]+');
Route::pattern('registration', '[0-9]+');
Route::pattern('joinRequest', '[0-9]+');
Route::pattern('invite', '[0-9]+');
Route::pattern('application', '[0-9]+');

// ---------- Публичный сайт ----------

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

    // Команды

    // Заявки на вступление

    // Приглашения

    // Мероприятия (администратор) — /events/new объявлен до /events/{event}, у {event} — только цифры

    // Регистрация команд

    // ---------- Администратор ----------
    Route::middleware('can:admin')->group(function () {});
});
