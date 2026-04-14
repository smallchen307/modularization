<?php

use Illuminate\Support\Facades\Route;
use Modules\Workflow\Http\Controllers\WorkflowController;

$pattern = ['resourceKey' => '[a-z][a-z0-9_-]*', 'id' => '[0-9]+'];

Route::middleware(['auth:sanctum'])->group(function () use ($pattern) {
    Route::post('/admin/{resourceKey}/{id}/transition', [WorkflowController::class, 'transition'])
        ->where($pattern);

    Route::get('/api/{resourceKey}/{id}/transitions', [WorkflowController::class, 'availableTransitions'])
        ->where($pattern);

    Route::get('/api/{resourceKey}/{id}/transition-history', [WorkflowController::class, 'history'])
        ->where($pattern);
});
