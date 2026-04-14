<?php

use Illuminate\Support\Facades\Route;
use Modules\Content\Http\Controllers\CategoryController;
use Modules\Content\Http\Controllers\PostController;

// Public routes — no authentication required
Route::get('/api/posts', [PostController::class, 'publicList']);
Route::get('/api/posts/{slug}', [PostController::class, 'publicShow']);
Route::get('/api/categories', [CategoryController::class, 'publicList']);

// Admin post routes
Route::middleware(['auth:sanctum', 'can:posts:manage'])->group(function () {
    Route::get('/admin/posts',          [PostController::class, 'adminList']);
    Route::get('/admin/posts/{id}',     [PostController::class, 'adminShow']);
    Route::post('/admin/posts',         [PostController::class, 'store']);
    Route::put('/admin/posts/{id}',     [PostController::class, 'update']);
    Route::delete('/admin/posts/{id}',  [PostController::class, 'destroy']);
});

// Admin category routes
Route::middleware(['auth:sanctum', 'can:categories:manage'])->group(function () {
    Route::get('/admin/categories',         [CategoryController::class, 'adminList']);
    Route::get('/admin/categories/{id}',    [CategoryController::class, 'adminShow']);
    Route::post('/admin/categories',        [CategoryController::class, 'store']);
    Route::put('/admin/categories/{id}',    [CategoryController::class, 'update']);
    Route::delete('/admin/categories/{id}', [CategoryController::class, 'destroy']);
});
