<?php

use Illuminate\Support\Facades\Route;
use Modules\Dashboard\Http\Controllers\DashboardController;

Route::middleware(['auth:sanctum', 'can:dashboard:view'])->group(function () {
    Route::get('/api/dashboard/stats', [DashboardController::class, 'stats']);
    Route::get('/api/dashboard/charts/{chartKey}', [DashboardController::class, 'chart'])
        ->where('chartKey', '[a-z][a-z0-9_-]*');
});
