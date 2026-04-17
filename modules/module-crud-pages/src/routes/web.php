<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Modules\Crud\ResourceRegistry;

/**
 * Generic admin CRUD Inertia pages — any resource registered in
 * ResourceRegistry gets list + create + edit pages automatically.
 */
Route::middleware(['web', 'auth:sanctum'])->group(function () {

    Route::get('/admin/panel/resources/{resourceKey}', function (string $resourceKey) {
        $manifest = ResourceRegistry::get($resourceKey);
        abort_if($manifest === null, 404, "Resource '{$resourceKey}' not registered");
        abort_unless(auth()->user()?->can("{$resourceKey}:view"), 403);

        return Inertia::render('Admin/Resource/Index', [
            'resourceKey' => $resourceKey,
            'manifest'    => [
                'resourceKey' => $manifest->resourceKey,
                'label'       => $manifest->label,
                'fields'      => $manifest->fields,
                'perPage'     => $manifest->perPage,
                'defaultSort' => $manifest->defaultSort,
            ],
        ]);
    })->where('resourceKey', '[a-z][a-z0-9_-]*')->name('admin.resource.index');

    Route::get('/admin/panel/resources/{resourceKey}/create', function (string $resourceKey) {
        $manifest = ResourceRegistry::get($resourceKey);
        abort_if($manifest === null, 404);
        abort_unless(auth()->user()?->can("{$resourceKey}:create"), 403);

        return Inertia::render('Admin/Resource/Form', [
            'resourceKey' => $resourceKey,
            'manifest'    => [
                'resourceKey' => $manifest->resourceKey,
                'label'       => $manifest->label,
                'fields'      => $manifest->fields,
                'perPage'     => $manifest->perPage,
                'defaultSort' => $manifest->defaultSort,
            ],
            'mode'        => 'create',
            'item'        => null,
        ]);
    })->where('resourceKey', '[a-z][a-z0-9_-]*')->name('admin.resource.create');

    Route::get('/admin/panel/resources/{resourceKey}/{id}/edit', function (string $resourceKey, int $id) {
        $manifest = ResourceRegistry::get($resourceKey);
        abort_if($manifest === null, 404);
        abort_unless(auth()->user()?->can("{$resourceKey}:update"), 403);

        $model = $manifest->model()->findOrFail($id);

        return Inertia::render('Admin/Resource/Form', [
            'resourceKey' => $resourceKey,
            'manifest'    => [
                'resourceKey' => $manifest->resourceKey,
                'label'       => $manifest->label,
                'fields'      => $manifest->fields,
                'perPage'     => $manifest->perPage,
                'defaultSort' => $manifest->defaultSort,
            ],
            'mode'        => 'edit',
            'item'        => $model->toArray(),
        ]);
    })->where(['resourceKey' => '[a-z][a-z0-9_-]*', 'id' => '[0-9]+'])->name('admin.resource.edit');
});
