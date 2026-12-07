<?php

use App\Http\Controllers\AuditController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:admin'])->group(function () {
    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
});
