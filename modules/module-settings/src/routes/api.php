<?php

use Illuminate\Support\Facades\Route;
use Modules\Settings\Http\Controllers\SettingsController;

// Public — no authentication required
Route::get('/api/settings', [SettingsController::class, 'publicIndex']);

// Admin — requires authentication + fine-grained permissions
Route::middleware(['auth:sanctum', 'can:settings:view'])->group(function () {
    Route::get('/admin/settings', [SettingsController::class, 'adminIndex']);
});

Route::middleware(['auth:sanctum', 'can:settings:update'])->group(function () {
    Route::put('/admin/settings',              [SettingsController::class, 'bulkUpdate']);
    Route::delete('/admin/settings/{key}',     [SettingsController::class, 'destroy']);
});
