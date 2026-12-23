<?php

use App\Http\Controllers\Settings\RulePackController;
use Illuminate\Support\Facades\Route;

Route::get('/settings/rule-packs', [RulePackController::class, 'index'])
    ->name('settings.rule-packs.index');
Route::get('/settings/rule-packs/create', [RulePackController::class, 'create'])
    ->name('settings.rule-packs.create');
Route::post('/settings/rule-packs', [RulePackController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('settings.rule-packs.store');
Route::get('/settings/rule-packs/{rulePack}/edit', [RulePackController::class, 'edit'])
    ->name('settings.rule-packs.edit');
Route::put('/settings/rule-packs/{rulePack}', [RulePackController::class, 'update'])
    ->middleware('throttle:10,1')
    ->name('settings.rule-packs.update');
Route::delete('/settings/rule-packs/{rulePack}', [RulePackController::class, 'destroy'])
    ->middleware('throttle:10,1')
    ->name('settings.rule-packs.destroy');
Route::post('/settings/rule-packs/{rulePack}/approve', [RulePackController::class, 'approve'])
    ->middleware('throttle:10,1')
    ->name('settings.rule-packs.approve');
