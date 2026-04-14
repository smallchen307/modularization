<?php

use Illuminate\Support\Facades\Route;
use Modules\Faq\Http\Controllers\FaqCategoryController;
use Modules\Faq\Http\Controllers\FaqController;

// Public routes — no authentication required
Route::get('/api/faqs', [FaqController::class, 'publicList']);
Route::get('/api/faq-categories', [FaqCategoryController::class, 'publicList']);

// Admin FAQ routes
Route::middleware(['auth:sanctum', 'can:faqs:manage'])->group(function () {
    Route::get('/admin/faqs',          [FaqController::class, 'adminList']);
    Route::get('/admin/faqs/{id}',     [FaqController::class, 'adminShow']);
    Route::post('/admin/faqs',         [FaqController::class, 'store']);
    Route::put('/admin/faqs/{id}',     [FaqController::class, 'update']);
    Route::delete('/admin/faqs/{id}',  [FaqController::class, 'destroy']);
});

// Admin FAQ category routes
Route::middleware(['auth:sanctum', 'can:faq_categories:manage'])->group(function () {
    Route::get('/admin/faq-categories',         [FaqCategoryController::class, 'adminList']);
    Route::get('/admin/faq-categories/{id}',    [FaqCategoryController::class, 'adminShow']);
    Route::post('/admin/faq-categories',        [FaqCategoryController::class, 'store']);
    Route::put('/admin/faq-categories/{id}',    [FaqCategoryController::class, 'update']);
    Route::delete('/admin/faq-categories/{id}', [FaqCategoryController::class, 'destroy']);
});
