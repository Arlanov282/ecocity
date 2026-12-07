<?php

use App\Http\Controllers\InviteController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::post('/teams/{team}/invites', [InviteController::class, 'store'])->name('invites.store');
    Route::delete('/invites/{invite}', [InviteController::class, 'revoke'])->whereNumber('invite')->name('invites.revoke');
    Route::post('/invite/{token}', [InviteController::class, 'accept'])->name('invites.accept');
});

// Страница приглашения доступна гостю (вход/регистрация с возвратом).
Route::get('/invite/{token}', [InviteController::class, 'show'])->name('invites.show');
