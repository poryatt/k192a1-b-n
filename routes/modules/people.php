<?php

use App\Http\Controllers\Organization\DependentController;
use App\Http\Controllers\Organization\DocumentController;
use Illuminate\Support\Facades\Route;

Route::post('/employees/{employee}/dependents', [DependentController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('dependents.store');

Route::put('/employees/{employee}/dependents/{dependent}', [DependentController::class, 'update'])
    ->middleware('throttle:10,1')
    ->name('dependents.update');

Route::delete('/employees/{employee}/dependents/{dependent}', [DependentController::class, 'destroy'])
    ->middleware('throttle:10,1')
    ->name('dependents.destroy');

Route::post('/employees/{employee}/documents', [DocumentController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('documents.store');

Route::get('/employees/{employee}/documents/{document}/download', [DocumentController::class, 'download'])
    ->name('documents.download');
