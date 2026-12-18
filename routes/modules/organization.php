<?php

use App\Http\Controllers\Organization\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::get('/organization', [OrganizationController::class, 'index'])->name('organization.index');
Route::post('/organization/branches', [OrganizationController::class, 'storeBranch'])->name('organization.branches.store');
Route::put('/organization/branches/{branch}', [OrganizationController::class, 'updateBranch'])->name('organization.branches.update');
Route::post('/organization/departments', [OrganizationController::class, 'storeDepartment'])->name('organization.departments.store');
Route::put('/organization/departments/{department}', [OrganizationController::class, 'updateDepartment'])->name('organization.departments.update');
Route::post('/organization/positions', [OrganizationController::class, 'storePosition'])->name('organization.positions.store');
Route::put('/organization/positions/{position}', [OrganizationController::class, 'updatePosition'])->name('organization.positions.update');

Route::delete('/organization/branches/{branch}', [OrganizationController::class, 'destroyBranch'])
    ->name('organization.branches.destroy');

Route::delete('/organization/departments/{department}', [OrganizationController::class, 'destroyDepartment'])
    ->name('organization.departments.destroy');

Route::delete('/organization/positions/{position}', [OrganizationController::class, 'destroyPosition'])
    ->name('organization.positions.destroy');
