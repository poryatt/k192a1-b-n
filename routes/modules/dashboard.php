<?php

use App\Http\Controllers\DashboardProgressController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard/progress', DashboardProgressController::class)->name('dashboard.progress');
