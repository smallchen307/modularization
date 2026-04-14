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
            'slug'        => ['required', 'string', 'max:255', 'unique:faq_categories,slug'.($categoryId ? ','.$categoryId : '')],
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sort'        => ['nullable', 'integer'],
            'is_active'   => ['nullable', 'boolean'],
        ];
    }
}
