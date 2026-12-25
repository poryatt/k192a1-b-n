<?php

use App\Http\Controllers\Deadlines\DeadlineController;
use Illuminate\Support\Facades\Route;

Route::get('/deadlines', [DeadlineController::class, 'index'])
    ->name('deadlines.index');

Route::post('/deadlines/sync', [DeadlineController::class, 'sync'])
    ->middleware('throttle:10,1')
    ->name('deadlines.sync');

Route::post('/deadlines/{deadline}/complete', [DeadlineController::class, 'complete'])
    ->whereNumber('deadline')
    ->middleware('throttle:20,1')
    ->name('deadlines.complete');

Route::post('/notifications/{notification}/read', [DeadlineController::class, 'markRead'])
    ->whereNumber('notification')
    ->middleware('throttle:60,1')
    ->name('notifications.read');
