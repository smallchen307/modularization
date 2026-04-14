<?php

use Illuminate\Support\Facades\Route;
use Modules\Inapp\Http\Controllers\AdminNotificationController;
use Modules\Inapp\Http\Controllers\NotificationController;

// Public API — authenticated user's own notifications
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/api/notifications',               [NotificationController::class, 'index']);
    Route::put('/api/notifications/read-all',      [NotificationController::class, 'markAllRead']);
    Route::get('/api/notifications/unread-count',  [NotificationController::class, 'unreadCount']);
    Route::put('/api/notifications/{id}/read',     [NotificationController::class, 'markRead']);
});

// Admin API — requires notifications:send permission
// Throttle admin send to mitigate spam / accidental mass-notify.
Route::middleware(['auth:sanctum', 'can:notifications:send', 'throttle:60,1'])->group(function () {
    Route::post('/admin/notifications', [AdminNotificationController::class, 'send']);
});
