<?php

use Illuminate\Support\Facades\Route;
use Modules\File\Http\Controllers\FileController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/api/files',         [FileController::class, 'index'])->middleware('can:files:view');
    Route::post('/api/files',        [FileController::class, 'store']);
    Route::get('/api/files/{id}',    [FileController::class, 'show']);
    Route::delete('/api/files/{id}', [FileController::class, 'destroy']);
});
