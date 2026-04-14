<?php

use Illuminate\Support\Facades\Route;
use Modules\Line\Http\Controllers\LineMessageController;
use Modules\Line\Http\Controllers\LineTestController;

// Admin message list — requires line:view permission
Route::middleware(['auth:sanctum', 'can:line:view'])->group(function () {
    Route::get('/admin/line/messages', [LineMessageController::class, 'index']);
});

// Test send — requires line:send permission
Route::middleware(['auth:sanctum', 'can:line:send'])->group(function () {
    Route::post('/admin/line/test', [LineTestController::class, 'send']);
});
