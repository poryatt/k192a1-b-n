<?php

use App\Http\Controllers\Auth\OnboardingController;
use Illuminate\Support\Facades\Route;

Route::get('/onboarding', [OnboardingController::class, 'create'])
    ->withoutMiddleware(['auth', 'active'])
    ->middleware('guest')
    ->name('onboarding.create');

Route::post('/onboarding', [OnboardingController::class, 'store'])
    ->withoutMiddleware(['auth', 'active'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('onboarding.store');
