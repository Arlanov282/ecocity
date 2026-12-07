<?php

use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

Route::get('/volunteer', [VolunteerController::class, 'show'])->name('volunteer');
Route::post('/volunteer', [VolunteerController::class, 'store'])->middleware('guest')->name('volunteer.store');
Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');
