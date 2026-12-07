<?php

use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:admin'])->group(function () {
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/events/{event}', [ReportController::class, 'event'])->whereNumber('event')->name('reports.event');
    Route::get('/reports/events/{event}.csv', [ReportController::class, 'eventCsv'])->whereNumber('event')->name('reports.event.csv');
});
