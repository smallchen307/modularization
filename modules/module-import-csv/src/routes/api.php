<?php

use Illuminate\Support\Facades\Route;
use Modules\Import\Http\Controllers\ImportController;

// FR-IMPORT-002 / FR-IMPORT-003: import endpoints live under /admin/
// Permission checks (imports:create / imports:view) are enforced in the controller.
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/admin/{resourceKey}/import/preview', [ImportController::class, 'preview'])
        ->where('resourceKey', '[a-z][a-z0-9_-]*');

    Route::post('/admin/{resourceKey}/import/confirm', [ImportController::class, 'confirm'])
        ->where('resourceKey', '[a-z][a-z0-9_-]*');

    Route::get('/admin/imports/{jobId}', [ImportController::class, 'show'])
        ->where('jobId', '[0-9]+');
});
