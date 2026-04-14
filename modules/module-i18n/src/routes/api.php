<?php

use Illuminate\Support\Facades\Route;
use Modules\I18n\Http\Controllers\TranslationController;

// Public endpoint — frontend reads translations for the current locale
Route::get('/api/translations', [TranslationController::class, 'publicList']);

// Admin management endpoints
Route::middleware(['auth:sanctum', 'can:translations:manage'])->group(function () {
    Route::post('/admin/translations',        [TranslationController::class, 'store']);
    Route::put('/admin/translations/{id}',    [TranslationController::class, 'update']);
    Route::delete('/admin/translations/{id}', [TranslationController::class, 'destroy']);
});
