<?php

use App\Core\ModuleInspector;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (ModuleInspector $inspector) {
    $data = $inspector->all();

    return Inertia::render('Home', [
        'modules' => $data['modules'],
        'entries' => $inspector->entries(),
        'preset'  => $data['preset'],
    ]);
})->name('home');

// Developer-only inspection dashboard. Gated to local / testing to avoid
// leaking internal structure in production.
Route::get('/_modules', function (ModuleInspector $inspector) {
    abort_unless(app()->environment(['local', 'testing', 'development']), 404);

    return Inertia::render('Modules/Dashboard', $inspector->all());
})->name('modules.dashboard');
