<?php

use App\Http\Controllers\Ops\DataExportController;
use Illuminate\Support\Facades\Route;

Route::get('/exports', [DataExportController::class, 'index'])
    ->name('exports.index');

Route::post('/exports', [DataExportController::class, 'export'])
    ->middleware('throttle:10,1')
    ->name('exports.run');
