<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Admin CRUD pages (stubs). Full React templates ship in Stage 27+ Demo stages.
Route::get('/admin/resources/{resourceKey}', fn (string $resourceKey) => Inertia::render('Welcome', [
    'message' => "資源列表 {$resourceKey}（待實作頁面）",
]))->where('resourceKey', '[a-z][a-z0-9_-]*');

Route::get('/admin/resources/{resourceKey}/new', fn (string $resourceKey) => Inertia::render('Welcome', [
    'message' => "新增 {$resourceKey}（待實作頁面）",
]))->where('resourceKey', '[a-z][a-z0-9_-]*');

Route::get('/admin/resources/{resourceKey}/{id}', fn (string $resourceKey, int $id) => Inertia::render('Welcome', [
    'message' => "資源詳情 {$resourceKey}/{$id}（待實作頁面）",
]))->where(['resourceKey' => '[a-z][a-z0-9_-]*', 'id' => '[0-9]+']);

Route::get('/admin/resources/{resourceKey}/{id}/edit', fn (string $resourceKey, int $id) => Inertia::render('Welcome', [
    'message' => "編輯 {$resourceKey}/{$id}（待實作頁面）",
]))->where(['resourceKey' => '[a-z][a-z0-9_-]*', 'id' => '[0-9]+']);
