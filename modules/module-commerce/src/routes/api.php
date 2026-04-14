<?php

use Illuminate\Support\Facades\Route;
use Modules\Commerce\Http\Controllers\CartController;
use Modules\Commerce\Http\Controllers\CheckoutController;
use Modules\Commerce\Http\Controllers\OrderAdminController;
use Modules\Commerce\Http\Controllers\PaymentWebhookController;

Route::get('/api/cart', [CartController::class, 'show']);
Route::post('/api/cart', [CartController::class, 'add']);
Route::delete('/api/cart/{itemId}', [CartController::class, 'remove'])->where('itemId', '[0-9]+');
Route::post('/api/checkout', [CheckoutController::class, 'checkout']);
Route::post('/api/payments/callback', [PaymentWebhookController::class, 'callback']);

Route::middleware(['auth:sanctum', 'can:orders:view'])->group(function () {
    Route::get('/admin/orders', [OrderAdminController::class, 'index']);
    Route::get('/admin/orders/{id}', [OrderAdminController::class, 'show'])->where('id', '[0-9]+');
});

Route::middleware(['auth:sanctum', 'can:orders:update'])->group(function () {
    Route::post('/admin/orders/{id}/ship', [OrderAdminController::class, 'ship'])->where('id', '[0-9]+');
});

Route::middleware(['auth:sanctum', 'can:orders:cancel'])->group(function () {
    Route::post('/admin/orders/{id}/cancel', [OrderAdminController::class, 'cancel'])->where('id', '[0-9]+');
});

Route::middleware(['auth:sanctum', 'can:orders:refund'])->group(function () {
    Route::post('/admin/orders/{id}/refund', [OrderAdminController::class, 'refund'])->where('id', '[0-9]+');
});
