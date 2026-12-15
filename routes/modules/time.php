<?php

use App\Http\Controllers\Time\HolidayController;
use App\Http\Controllers\Time\WorkweekController;
use Illuminate\Support\Facades\Route;

Route::get('/time/holidays', [HolidayController::class, 'index'])->name('time.holidays.index');
Route::post('/time/holidays', [HolidayController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('time.holidays.store');
Route::delete('/time/holidays/{holiday}', [HolidayController::class, 'destroy'])
    ->middleware('throttle:10,1')
    ->name('time.holidays.destroy');

Route::get('/time/workweek', [WorkweekController::class, 'edit'])->name('time.workweek.edit');
Route::put('/time/workweek', [WorkweekController::class, 'update'])
    ->middleware('throttle:10,1')
    ->name('time.workweek.update');
