<?php

use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->whereNumber('team')->name('teams.show');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->whereNumber('team')->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->whereNumber('team')->name('teams.update');
});
