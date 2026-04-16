<?php

use App\Core\ArchitectureInspector;
use App\Core\ModuleInspector;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (ModuleInspector $inspector) {
    $data = $inspector->all();

    return Inertia::render('Home', [
        'modules' => $data['modules'],
        'entries' => $inspector->entries(),
        'preset'  => $data['preset'],
        'dev_tools_available' => app()->environment(['local', 'testing', 'development']),
    ]);
})->name('home');

// Developer-only inspection dashboard. Gated to local / testing to avoid
// leaking internal structure in production.
Route::get('/_modules', function (ModuleInspector $inspector) {
    abort_unless(app()->environment(['local', 'testing', 'development']), 404);

    return Inertia::render('Modules/Dashboard', $inspector->all());
})->name('modules.dashboard');

// Architecture overview — what this project IS (preset, website type, managed
// objects, entries, seeders, acceptance) vs /_modules (what's actually running).
Route::get('/_architecture', function (ArchitectureInspector $inspector) {
    abort_unless(app()->environment(['local', 'testing', 'development']), 404);

    return Inertia::render('Modules/Architecture', $inspector->overview());
})->name('modules.architecture');
