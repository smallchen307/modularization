<?php

use Illuminate\Support\Facades\Route;
use Modules\Crud\Http\Controllers\ResourceController;

/**
 * Dynamic CRUD routes. `resourceKey` whitelist is enforced in the controller
 * by ResourceRegistry::get() — unknown keys return RESOURCE_NOT_FOUND 404.
 */
Route::prefix('api')->middleware('auth:sanctum')->group(function () {
    Route::get('{resourceKey}', [ResourceController::class, 'index'])
        ->where('resourceKey', '[a-z][a-z0-9_-]*');
    Route::get('{resourceKey}/{id}', [ResourceController::class, 'show'])
        ->where(['resourceKey' => '[a-z][a-z0-9_-]*', 'id' => '[0-9]+']);
    Route::post('{resourceKey}', [ResourceController::class, 'store'])
        ->where('resourceKey', '[a-z][a-z0-9_-]*');
    Route::match(['put', 'patch'], '{resourceKey}/{id}', [ResourceController::class, 'update'])
        ->where(['resourceKey' => '[a-z][a-z0-9_-]*', 'id' => '[0-9]+']);
    Route::delete('{resourceKey}/{id}', [ResourceController::class, 'destroy'])
        ->where(['resourceKey' => '[a-z][a-z0-9_-]*', 'id' => '[0-9]+']);
});
