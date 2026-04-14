<?php

use Illuminate\Support\Facades\Route;
use Modules\Booking\Http\Controllers\AvailabilityController;
use Modules\Booking\Http\Controllers\BookingAdminController;
use Modules\Booking\Http\Controllers\BookingController;
use Modules\Booking\Http\Controllers\ServiceController;

Route::get('/api/services', [ServiceController::class, 'index']);
Route::get('/api/availability', [AvailabilityController::class, 'index']);
Route::post('/api/bookings', [BookingController::class, 'create']);

Route::middleware(['auth:sanctum'])->group(function () {
    Route::delete('/api/bookings/{id}', [BookingController::class, 'cancel'])->where('id', '[0-9]+');
});

Route::middleware(['auth:sanctum', 'can:bookings:view'])->group(function () {
    Route::get('/admin/bookings', [BookingAdminController::class, 'index']);
});

Route::middleware(['auth:sanctum', 'can:bookings:approve'])->group(function () {
    Route::post('/admin/bookings/{id}/confirm', [BookingAdminController::class, 'confirm'])->where('id', '[0-9]+');
});

Route::middleware(['auth:sanctum', 'can:bookings:update'])->group(function () {
    Route::post('/admin/bookings/{id}/check-in', [BookingAdminController::class, 'checkIn'])->where('id', '[0-9]+');
    Route::post('/admin/bookings/{id}/complete', [BookingAdminController::class, 'complete'])->where('id', '[0-9]+');
    Route::post('/admin/bookings/{id}/no-show', [BookingAdminController::class, 'noShow'])->where('id', '[0-9]+');
});
