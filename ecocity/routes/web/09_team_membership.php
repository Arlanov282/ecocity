<?php

use App\Http\Controllers\JoinRequestController;
use App\Http\Controllers\TeamMembershipController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::post('/teams/{team}/leave', [TeamMembershipController::class, 'leave'])->name('teams.leave');
    Route::delete('/teams/{team}/members/{user}', [TeamMembershipController::class, 'kick'])->name('teams.kick');
    Route::post('/teams/{team}/captain', [TeamMembershipController::class, 'transfer'])->name('teams.transfer');

    Route::post('/teams/{team}/requests', [JoinRequestController::class, 'store'])->name('requests.store');
    Route::delete('/requests/{joinRequest}', [JoinRequestController::class, 'withdraw'])->name('requests.withdraw');
    Route::post('/requests/{joinRequest}/approve', [JoinRequestController::class, 'approve'])->name('requests.approve');
    Route::post('/requests/{joinRequest}/reject', [JoinRequestController::class, 'reject'])->name('requests.reject');
});
