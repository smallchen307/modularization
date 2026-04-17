<?php
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Modules\Workflow\WorkflowRegistry;

Route::middleware(["web", "auth:sanctum"])->group(function () {
    Route::get("/admin/panel/workflows", fn () => Inertia::render("Admin/Workflows"))
        ->name("admin.panel.workflows");

    Route::get("/admin/panel/workflows/api", function () {
        $all = WorkflowRegistry::all();
        $items = [];
        foreach ($all as $key => $config) {
            $items[] = array_merge(["key" => $key], $config);
        }
        return response()->json(["items" => $items]);
    })->name("admin.panel.workflows.api");
});
