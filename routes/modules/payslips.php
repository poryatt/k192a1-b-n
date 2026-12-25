<?php

use App\Http\Controllers\Payroll\PayslipController;
use Illuminate\Support\Facades\Route;

Route::get('/payslips', [PayslipController::class, 'index'])
    ->name('payslips.index');

Route::post('/payslips/runs/{run}/generate', [PayslipController::class, 'generate'])
    ->whereNumber('run')
    ->middleware('throttle:30,1')
    ->name('payslips.generate');

Route::get('/payslips/runs/{run}/print', [PayslipController::class, 'printBatch'])
    ->whereNumber('run')
    ->middleware('throttle:60,1')
    ->name('payslips.batch');

Route::get('/payslips/{payslip}/print', [PayslipController::class, 'printSingle'])
    ->whereNumber('payslip')
    ->middleware('throttle:60,1')
    ->name('payslips.print');
