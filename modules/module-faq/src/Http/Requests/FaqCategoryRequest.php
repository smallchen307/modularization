<?php

namespace Modules\Faq\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FaqCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Auth and permission checks are applied at the route level.
        return true;
    }

    public function rules(): array
    {
        $categoryId = $this->route('id');

        return [
            // Canonical SEO-safe slug matching module-content regex.
            'slug'        => ['required', 'string', 'max:255', 'regex:/^[a-z0-9][a-z0-9\-_]*$/', 'unique:faq_categories,slug'.($categoryId ? ','.$categoryId : '')],
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sort'        => ['nullable', 'integer'],
            'is_active'   => ['nullable', 'boolean'],
        ];
    }
}
