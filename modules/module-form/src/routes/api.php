<?php

use Illuminate\Support\Facades\Route;
use Modules\Form\Http\Controllers\FormController;
use Modules\Form\Http\Controllers\SubmissionController;

// Public submit endpoint — rate-limited 5 per minute per IP, no auth required
Route::post('/forms/{slug}/submit', [SubmissionController::class, 'submit'])
    ->middleware('throttle:5,1');

// Admin form management — authenticated + permission check
Route::middleware(['auth:sanctum', 'can:forms:view'])->group(function () {
    Route::get('/admin/forms', [FormController::class, 'index']);
    Route::get('/admin/forms/{slug}/submissions', [SubmissionController::class, 'index']);
});

Route::middleware(['auth:sanctum', 'can:forms:manage'])->group(function () {
    Route::post('/admin/forms',          [FormController::class, 'store']);
    Route::put('/admin/forms/{slug}',    [FormController::class, 'update']);
    Route::delete('/admin/forms/{slug}', [FormController::class, 'destroy']);
});
