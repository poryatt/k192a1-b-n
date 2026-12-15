<?php

use App\Http\Controllers\Attendance\DayController as AttendanceDayController;
use App\Http\Controllers\Attendance\ImportController as AttendanceImportController;
use App\Http\Controllers\Attendance\ImportPreviewController as AttendanceImportPreviewController;
use App\Http\Controllers\Attendance\PeriodController as AttendancePeriodController;
use App\Http\Controllers\Attendance\PunchController as AttendancePunchController;
use Illuminate\Support\Facades\Route;

Route::get('/attendance', [AttendancePeriodController::class, 'index'])->name('attendance.periods.index');
Route::post('/attendance/periods', [AttendancePeriodController::class, 'store'])
    ->middleware('throttle:attendance-admin')
    ->name('attendance.periods.store');
Route::get('/attendance/template', [AttendancePeriodController::class, 'template'])->name('attendance.template');
Route::get('/attendance/periods/{period}', [AttendancePeriodController::class, 'show'])->name('attendance.periods.show');
Route::post('/attendance/periods/{period}/close', [AttendancePeriodController::class, 'close'])
    ->middleware('throttle:attendance-admin')
    ->name('attendance.periods.close');
Route::post('/attendance/periods/{period}/reopen', [AttendancePeriodController::class, 'reopen'])
    ->middleware('throttle:attendance-admin')
    ->name('attendance.periods.reopen');
Route::get('/attendance/import', [AttendanceImportPreviewController::class, 'create'])
    ->name('attendance.import.create');
Route::post('/attendance/import/preview', [AttendanceImportPreviewController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('attendance.import.preview.store');
Route::get('/attendance/import/preview/{preview}', [AttendanceImportPreviewController::class, 'show'])
    ->name('attendance.import.preview.show');
Route::post('/attendance/import/preview/{preview}/commit', [AttendanceImportPreviewController::class, 'commit'])
    ->middleware('throttle:10,1')
    ->name('attendance.import.preview.commit');
Route::post('/attendance/periods/{period}/import', [AttendanceImportController::class, 'store'])
    ->middleware('throttle:attendance-import')
    ->name('attendance.periods.import');
Route::post('/attendance/batches/{batch}/void', [AttendanceImportController::class, 'void'])
    ->middleware('throttle:attendance-admin')
    ->name('attendance.batches.void');
Route::post('/attendance/periods/{period}/days/{day}/correct', [AttendanceDayController::class, 'correct'])
    ->middleware('throttle:attendance-admin')
    ->name('attendance.days.correct');
Route::post('/attendance/punches/{punch}/resolve', [AttendancePunchController::class, 'resolve'])
    ->middleware('throttle:attendance-resolve')
    ->name('attendance.punches.resolve');
