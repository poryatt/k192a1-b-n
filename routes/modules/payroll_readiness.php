<?php

use App\Http\Controllers\Payroll\ReadinessController;
use Illuminate\Support\Facades\Route;

Route::get('/payroll/readiness', [ReadinessController::class, 'index'])
    ->name('payroll.readiness.index');
Route::get('/payroll/readiness/{period}', [ReadinessController::class, 'show'])
    ->name('payroll.readiness.show');
Route::post('/payroll/readiness/{period}/confirm', [ReadinessController::class, 'confirm'])
    ->middleware('throttle:20,1')
    ->name('payroll.readiness.confirm');
