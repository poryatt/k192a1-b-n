<?php

use App\Http\Controllers\AllowanceTypeController;
use App\Http\Controllers\Attendance\DayController as AttendanceDayController;
use App\Http\Controllers\Attendance\ImportController as AttendanceImportController;
use App\Http\Controllers\Attendance\PeriodController as AttendancePeriodController;
use App\Http\Controllers\Attendance\PunchController as AttendancePunchController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\CompanySettingsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Organization\ContractController;
use App\Http\Controllers\Organization\EmployeeController;
use App\Http\Controllers\Organization\OrganizationController;
use App\Http\Controllers\Organization\SalaryChangeController;
use App\Http\Controllers\Settings\UserController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/organization', [OrganizationController::class, 'index'])->name('organization.index');
    Route::post('/organization/branches', [OrganizationController::class, 'storeBranch'])->name('organization.branches.store');
    Route::put('/organization/branches/{branch}', [OrganizationController::class, 'updateBranch'])->name('organization.branches.update');
    Route::post('/organization/departments', [OrganizationController::class, 'storeDepartment'])->name('organization.departments.store');
    Route::put('/organization/departments/{department}', [OrganizationController::class, 'updateDepartment'])->name('organization.departments.update');
    Route::post('/organization/positions', [OrganizationController::class, 'storePosition'])->name('organization.positions.store');
    Route::put('/organization/positions/{position}', [OrganizationController::class, 'updatePosition'])->name('organization.positions.update');

    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');

    Route::get('/employees/{employee}/contracts/create', [ContractController::class, 'create'])->name('contracts.create');
    Route::post('/employees/{employee}/contracts', [ContractController::class, 'store'])->name('contracts.store');

    Route::get('/contracts/{contract}', [ContractController::class, 'show'])->name('contracts.show');
    Route::get('/contracts/{contract}/edit', [ContractController::class, 'edit'])->name('contracts.edit');
    Route::put('/contracts/{contract}', [ContractController::class, 'update'])->name('contracts.update');
    Route::post('/contracts/{contract}/allowances', [ContractController::class, 'storeAllowance'])->name('contracts.allowances.store');
    Route::put('/contracts/{contract}/allowances/{allowance}', [ContractController::class, 'updateAllowance'])->name('contracts.allowances.update');
    Route::post('/contracts/{contract}/salary-changes', [SalaryChangeController::class, 'store'])->name('contracts.salary-changes.store');

    Route::get('/attendance', [AttendancePeriodController::class, 'index'])->name('attendance.periods.index');
    Route::post('/attendance/periods', [AttendancePeriodController::class, 'store'])
        ->middleware('throttle:attendance-admin')
        ->name('attendance.periods.store');
    Route::get('/attendance/template', [AttendancePeriodController::class, 'template'])->name('attendance.template');
    Route::get('/attendance/periods/{period}', [AttendancePeriodController::class, 'show'])->name('attendance.periods.show');
    Route::post('/attendance/periods/{period}/close', [AttendancePeriodController::class, 'close'])
        ->middleware('throttle:attendance-admin')
        ->name('attendance.periods.close');
    Route::post('/attendance/periods/{period}/reopen', [AttendancePeriodController::class, 'reopen'])
        ->middleware('throttle:attendance-admin')
        ->name('attendance.periods.reopen');
    Route::post('/attendance/periods/{period}/import', [AttendanceImportController::class, 'store'])
        ->middleware('throttle:attendance-import')
        ->name('attendance.periods.import');
    Route::post('/attendance/batches/{batch}/void', [AttendanceImportController::class, 'void'])
        ->middleware('throttle:attendance-admin')
        ->name('attendance.batches.void');
    Route::post('/attendance/periods/{period}/days/{day}/correct', [AttendanceDayController::class, 'correct'])
        ->middleware('throttle:attendance-admin')
        ->name('attendance.days.correct');
    Route::post('/attendance/punches/{punch}/resolve', [AttendancePunchController::class, 'resolve'])
        ->middleware('throttle:attendance-resolve')
        ->name('attendance.punches.resolve');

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

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
});
