<?php

use Illuminate\Support\Facades\Route;
use Modules\Rbac\Http\Controllers\RoleController;
use Modules\Rbac\Http\Controllers\UserRoleController;

Route::prefix('api')->middleware('auth:sanctum')->group(function () {
    Route::get('roles', [RoleController::class, 'index'])->middleware('can:roles:view');
    Route::post('roles', [RoleController::class, 'store'])->middleware('can:roles:create');
    Route::get('roles/{id}', [RoleController::class, 'show'])->middleware('can:roles:view');
    Route::put('roles/{id}', [RoleController::class, 'update'])->middleware('can:roles:update');
    Route::delete('roles/{id}', [RoleController::class, 'destroy'])->middleware('can:roles:delete');

    Route::get('permissions', [RoleController::class, 'permissions'])->middleware('can:roles:view');

    Route::post('users/{id}/roles', [UserRoleController::class, 'assign'])->middleware('can:roles:manage');
    Route::delete('users/{id}/roles/{roleId}', [UserRoleController::class, 'revoke'])->middleware('can:roles:manage');
});
