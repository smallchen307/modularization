<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['web'])->group(function () {
    Route::get('/contact', fn () => Inertia::render('Contact'))
        ->name('contact');
});
