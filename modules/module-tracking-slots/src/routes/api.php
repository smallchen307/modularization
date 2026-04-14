<?php

use Illuminate\Support\Facades\Route;
use Modules\Tracking\Http\Controllers\TrackingSlotController;

// Public endpoint — active slots for frontend layout injection
Route::get('/api/tracking-slots', [TrackingSlotController::class, 'publicList']);

// Admin management endpoints
Route::middleware(['auth:sanctum', 'can:tracking:manage'])->group(function () {
    Route::get('/admin/tracking-slots',         [TrackingSlotController::class, 'adminList']);
    Route::post('/admin/tracking-slots',        [TrackingSlotController::class, 'store']);
    Route::get('/admin/tracking-slots/{id}',    [TrackingSlotController::class, 'show']);
    Route::put('/admin/tracking-slots/{id}',    [TrackingSlotController::class, 'update']);
    Route::delete('/admin/tracking-slots/{id}', [TrackingSlotController::class, 'destroy']);
});
