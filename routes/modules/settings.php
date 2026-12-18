<?php

use App\Http\Controllers\Settings\AllowanceTypeController;
use App\Http\Controllers\Settings\CompanySettingsController;
use App\Http\Controllers\Settings\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/settings/allowance-types', [AllowanceTypeController::class, 'index'])->name('settings.allowance-types.index');
Route::post('/settings/allowance-types', [AllowanceTypeController::class, 'store'])->name('settings.allowance-types.store');
Route::put('/settings/allowance-types/{allowanceType}', [AllowanceTypeController::class, 'update'])->name('settings.allowance-types.update');

Route::get('/settings/company', [CompanySettingsController::class, 'edit'])->name('settings.company.edit');
Route::put('/settings/company', [CompanySettingsController::class, 'update'])->name('settings.company.update');

Route::get('/settings/users', [UserController::class, 'index'])->name('settings.users.index');
Route::get('/settings/users/create', [UserController::class, 'create'])->name('settings.users.create');
Route::post('/settings/users', [UserController::class, 'store'])->name('settings.users.store');
Route::post('/settings/users/{user}/deactivate', [UserController::class, 'deactivate'])->name('settings.users.deactivate');
Route::post('/settings/users/{user}/activate', [UserController::class, 'activate'])->name('settings.users.activate');
