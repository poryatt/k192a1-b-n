<?php

use App\Http\Controllers\People\ContractController;
use App\Http\Controllers\People\DependentController;
use App\Http\Controllers\People\DocumentController;
use App\Http\Controllers\People\EmployeeController;
use App\Http\Controllers\People\SalaryChangeController;
use Illuminate\Support\Facades\Route;

Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
Route::post('/employees/search', [EmployeeController::class, 'search'])
    ->middleware('throttle:10,1')
    ->name('employees.search');
Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
Route::post('/employees', [EmployeeController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('employees.store');
Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
Route::put('/employees/{employee}', [EmployeeController::class, 'update'])
    ->middleware('throttle:10,1')
    ->name('employees.update');

Route::get('/employees/{employee}/contracts/create', [ContractController::class, 'create'])->name('contracts.create');
Route::post('/employees/{employee}/contracts', [ContractController::class, 'store'])->name('contracts.store');

Route::get('/contracts/{contract}', [ContractController::class, 'show'])->name('contracts.show');
Route::get('/contracts/{contract}/edit', [ContractController::class, 'edit'])->name('contracts.edit');
Route::put('/contracts/{contract}', [ContractController::class, 'update'])->name('contracts.update');
Route::post('/contracts/{contract}/allowances', [ContractController::class, 'storeAllowance'])->name('contracts.allowances.store');
Route::put('/contracts/{contract}/allowances/{allowance}', [ContractController::class, 'updateAllowance'])->name('contracts.allowances.update');
Route::post('/contracts/{contract}/salary-changes', [SalaryChangeController::class, 'store'])->name('contracts.salary-changes.store');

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
