<?php

use Illuminate\Support\Facades\Route;
use Modules\Invoice\Http\Controllers\InvoiceController;

Route::middleware(['auth:sanctum', 'can:invoices:view'])->group(function () {
    Route::get('/admin/invoices', [InvoiceController::class, 'index']);
    Route::get('/admin/invoices/{id}', [InvoiceController::class, 'show'])->where('id', '[0-9]+');
});

Route::middleware(['auth:sanctum', 'can:invoices:void'])->group(function () {
    Route::post('/api/invoices/{id}/void', [InvoiceController::class, 'void'])->where('id', '[0-9]+');
});

Route::middleware(['auth:sanctum', 'can:invoices:allowance'])->group(function () {
    Route::post('/api/invoices/{id}/allowance', [InvoiceController::class, 'allowance'])->where('id', '[0-9]+');
});
