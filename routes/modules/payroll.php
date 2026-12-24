<?php

use App\Http\Controllers\Payroll\PayrollRunController;
use Illuminate\Support\Facades\Route;

Route::get('/payroll', [PayrollRunController::class, 'index'])
    ->name('payroll.index');

Route::get('/payroll/runs/{run}', [PayrollRunController::class, 'show'])
    ->name('payroll.runs.show');

Route::post('/payroll/runs', [PayrollRunController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('payroll.runs.store');

Route::post('/payroll/runs/{run}/calculate', [PayrollRunController::class, 'calculate'])
    ->middleware('throttle:20,1')
    ->name('payroll.runs.calculate');

Route::post('/payroll/runs/{run}/review', [PayrollRunController::class, 'review'])
    ->middleware('throttle:20,1')
    ->name('payroll.runs.review');

Route::post('/payroll/runs/{run}/approve', [PayrollRunController::class, 'approve'])
    ->middleware('throttle:20,1')
    ->name('payroll.runs.approve');

Route::post('/payroll/runs/{run}/lock', [PayrollRunController::class, 'lock'])
    ->middleware('throttle:20,1')
    ->name('payroll.runs.lock');

Route::post('/payroll/runs/{run}/void', [PayrollRunController::class, 'void'])
    ->middleware('throttle:20,1')
    ->name('payroll.runs.void');

Route::post('/payroll/runs/{run}/supersede', [PayrollRunController::class, 'supersede'])
    ->middleware('throttle:20,1')
    ->name('payroll.runs.supersede');

Route::post('/payroll/runs/{run}/warnings/{issue}/acknowledge', [PayrollRunController::class, 'acknowledgeWarning'])
    ->middleware('throttle:20,1')
    ->name('payroll.warnings.acknowledge');
