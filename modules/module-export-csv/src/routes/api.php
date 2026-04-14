<?php

use Illuminate\Support\Facades\Route;
use Modules\Export\Http\Controllers\ExportController;

// Per spec Ch.7.4 the export endpoint lives under /admin/, not /api/.
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/admin/{resourceKey}/export', [ExportController::class, 'export'])
        ->where('resourceKey', '[a-z][a-z0-9_-]*');
});
