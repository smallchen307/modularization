<?php

use Illuminate\Support\Facades\Route;
use Modules\Seo\Http\Controllers\SeoController;

// Public read endpoint — no auth required (front-end fetches SEO tags)
Route::get('/api/seo/{routeKey}', [SeoController::class, 'show']);

// Authenticated write endpoint — requires sanctum + seo:update permission
Route::middleware(['auth:sanctum', 'can:seo:update'])->group(function () {
    Route::put('/api/seo/{routeKey}', [SeoController::class, 'update']);
});
