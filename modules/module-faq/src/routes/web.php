<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Modules\Faq\Models\Faq;
use Modules\Faq\Models\FaqCategory;

// Public FAQ list — server-side fetches the live data so the page renders
// the first paint without a client-side round trip.
Route::get('/faq', function () {
    $categories = FaqCategory::orderBy('sort')->orderBy('id')->get(['id', 'name']);
    $faqs = Faq::query()
        ->where('is_active', true)
        ->orderBy('category_id')
        ->orderBy('sort')
        ->orderBy('id')
        ->get(['id', 'category_id', 'question', 'answer']);

    return Inertia::render('Faq/Index', [
        'categories' => $categories,
        'faqs' => $faqs,
    ]);
})->name('faq.index');
