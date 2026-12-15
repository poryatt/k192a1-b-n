<?php

use App\Http\Controllers\Organization\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::delete('/organization/branches/{branch}', [OrganizationController::class, 'destroyBranch'])
    ->name('organization.branches.destroy');

Route::delete('/organization/departments/{department}', [OrganizationController::class, 'destroyDepartment'])
    ->name('organization.departments.destroy');

Route::delete('/organization/positions/{position}', [OrganizationController::class, 'destroyPosition'])
    ->name('organization.positions.destroy');
