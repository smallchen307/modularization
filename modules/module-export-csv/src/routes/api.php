<?php

use Illuminate\Support\Facades\Route;
use Modules\Export\Http\Controllers\ExportController;

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/api/{resourceKey}/export', [ExportController::class, 'export']);
});
