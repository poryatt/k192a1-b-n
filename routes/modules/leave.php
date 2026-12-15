<?php

use App\Http\Controllers\Leave\LeaveController;
use Illuminate\Support\Facades\Route;

Route::get('/leave', [LeaveController::class, 'index'])->name('leave.index');

Route::post('/leave/types', [LeaveController::class, 'storeType'])
    ->middleware('throttle:10,1')
    ->name('leave.types.store');

Route::post('/leave/entries', [LeaveController::class, 'storeEntry'])
    ->middleware('throttle:10,1')
    ->name('leave.entries.store');

Route::get('/leave/entries/{leaveEntry}/edit', [LeaveController::class, 'editEntry'])
    ->name('leave.entries.edit');

Route::put('/leave/entries/{leaveEntry}', [LeaveController::class, 'updateEntry'])
    ->middleware('throttle:10,1')
    ->name('leave.entries.update');

Route::post('/leave/entries/{leaveEntry}/approve', [LeaveController::class, 'approve'])
    ->middleware('throttle:10,1')
    ->name('leave.entries.approve');

Route::post('/leave/entries/{leaveEntry}/reject', [LeaveController::class, 'reject'])
    ->middleware('throttle:10,1')
    ->name('leave.entries.reject');

Route::post('/leave/entries/{leaveEntry}/cancel', [LeaveController::class, 'cancel'])
    ->middleware('throttle:10,1')
    ->name('leave.entries.cancel');
