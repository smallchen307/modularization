<?php

use Illuminate\Support\Facades\Route;
use Modules\MessageLog\Http\Controllers\MessageLogController;

// Message log viewer — requires messages:view permission
Route::middleware(['auth:sanctum', 'can:messages:view'])->group(function () {
    Route::get('/admin/message-log', [MessageLogController::class, 'index']);
});

// Message retry — requires messages:retry permission
Route::middleware(['auth:sanctum', 'can:messages:retry'])->group(function () {
    Route::post('/admin/message-log/{id}/retry', [MessageLogController::class, 'retry']);
});
