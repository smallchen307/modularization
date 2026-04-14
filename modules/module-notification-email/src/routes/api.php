<?php

use Illuminate\Support\Facades\Route;
use Modules\Email\Http\Controllers\EmailLogController;
use Modules\Email\Http\Controllers\EmailTemplateController;
use Modules\Email\Http\Controllers\EmailTestController;

// Admin template management — requires email:manage permission
Route::middleware(['auth:sanctum', 'can:email:manage'])->group(function () {
    Route::get('/admin/email/templates',        [EmailTemplateController::class, 'index']);
    Route::get('/admin/email/templates/{id}',   [EmailTemplateController::class, 'show']);
    Route::post('/admin/email/templates',        [EmailTemplateController::class, 'store']);
    Route::put('/admin/email/templates/{id}',    [EmailTemplateController::class, 'update']);
    Route::delete('/admin/email/templates/{id}', [EmailTemplateController::class, 'destroy']);
});

// Admin log viewer — requires email:view permission
Route::middleware(['auth:sanctum', 'can:email:view'])->group(function () {
    Route::get('/admin/email/logs', [EmailLogController::class, 'index']);
});

// Test send — requires email:send permission
Route::middleware(['auth:sanctum', 'can:email:send'])->group(function () {
    Route::post('/admin/email/test', [EmailTestController::class, 'send']);
});
