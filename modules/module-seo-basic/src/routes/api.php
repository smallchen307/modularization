<?php

use Illuminate\Support\Facades\Route;
use Modules\Seo\Http\Controllers\SeoController;

// routeKey: alphanumeric + dash/underscore/slash (for /en/about-style paths)
$routeKeyPattern = '[a-zA-Z0-9/_\-]+';

Route::get('/api/seo/{routeKey}', [SeoController::class, 'show'])
    ->where('routeKey', $routeKeyPattern);

Route::middleware(['auth:sanctum', 'can:seo:update'])->group(function () use ($routeKeyPattern) {
    Route::put('/api/seo/{routeKey}', [SeoController::class, 'update'])
        ->where('routeKey', $routeKeyPattern);
});
