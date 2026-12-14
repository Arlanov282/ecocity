<?php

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
Route::middleware('guest')->group(function () {});

// ---------- Авторизованные пользователи ----------
Route::middleware('auth')->group(function () {
    // GET /logout не зарегистрирован — ответ 405

    // Команды

    // Заявки на вступление

    // Приглашения

    // Мероприятия (администратор) — /events/new объявлен до /events/{event}, у {event} — только цифры

    // Регистрация команд

    // ---------- Администратор ----------
    Route::middleware('can:admin')->group(function () {});
});
