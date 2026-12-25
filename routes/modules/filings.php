<?php

use App\Http\Controllers\Filings\StatutoryFilingController;
use Illuminate\Support\Facades\Route;

Route::get('/filings', [StatutoryFilingController::class, 'index'])
    ->name('filings.index');

Route::post('/filings', [StatutoryFilingController::class, 'store'])
    ->name('filings.store');

Route::get('/filings/{filing}/export', [StatutoryFilingController::class, 'export'])
    ->whereNumber('filing')
    ->middleware('throttle:30,1')
    ->name('filings.export');
