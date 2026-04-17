<?php
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Modules\FormBuilder\Models\FormDefinition;
use Modules\FormBuilder\Models\FormField;

Route::middleware(["web"])->group(function () {
    Route::get("/forms/{formKey}", function (string $formKey) {
        $def = FormDefinition::where("form_key", $formKey)->where("is_active", true)->first();
        abort_if($def === null, 404);
        $fields = FormField::where("form_id", $def->id)->orderBy("sort")->get();
        return Inertia::render("FormPublic", ["definition" => $def, "fields" => $fields]);
    })->where("formKey", "[a-z][a-z0-9_-]*")->name("form.public");
});
