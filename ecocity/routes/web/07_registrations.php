<?php

use App\Http\Controllers\EventRegistrationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::post('/events/{event}/registrations', [EventRegistrationController::class, 'store'])->whereNumber('event')->name('registrations.store');
    Route::post('/events/{event}/waitlist', [EventRegistrationController::class, 'waitlist'])->whereNumber('event')->name('registrations.waitlist');
    Route::delete('/registrations/{registration}', [EventRegistrationController::class, 'destroy'])->name('registrations.destroy');
    Route::post('/registrations/{registration}/exclude', [EventRegistrationController::class, 'exclude'])->name('registrations.exclude');
});
