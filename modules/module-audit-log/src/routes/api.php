<?php

use Illuminate\Support\Facades\Route;
use Modules\AuditLog\Http\Controllers\AuditLogController;

Route::middleware(['auth:sanctum', 'can:audit_log:view'])->group(function () {
    Route::get('/admin/audit-log', [AuditLogController::class, 'index']);
    Route::get('/api/audit-log', [AuditLogController::class, 'index']);
});
