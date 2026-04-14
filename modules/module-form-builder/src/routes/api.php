<?php

use Illuminate\Support\Facades\Route;
use Modules\FormBuilder\Http\Controllers\FormDefinitionController;

// Public endpoint — no authentication required
Route::get('/api/form-definitions/{form_key}', [FormDefinitionController::class, 'publicShow']);

// Admin endpoints — require authentication and form_builder:manage permission
Route::middleware(['auth:sanctum', 'can:form_builder:manage'])->group(function () {
    Route::get('/admin/form-definitions',              [FormDefinitionController::class, 'adminList']);
    Route::get('/admin/form-definitions/{id}',         [FormDefinitionController::class, 'adminShow']);
    Route::post('/admin/form-definitions',             [FormDefinitionController::class, 'store']);
    Route::put('/admin/form-definitions/{id}',         [FormDefinitionController::class, 'update']);
    Route::delete('/admin/form-definitions/{id}',      [FormDefinitionController::class, 'destroy']);
    Route::get('/admin/form-definitions/{id}/submissions', [FormDefinitionController::class, 'submissions']);
});
