<?php

use App\Http\Controllers\VolunteerApplicationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:admin'])->group(function () {
    Route::get('/applications', [VolunteerApplicationController::class, 'index'])->name('applications.index');
    Route::post('/applications/{application}/approve', [VolunteerApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('/applications/{application}/reject', [VolunteerApplicationController::class, 'reject'])->name('applications.reject');
});
