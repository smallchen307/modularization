<?php

namespace Modules\Content\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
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
            'name'        => ['required', 'string', 'max:255'],
            'slug'        => ['required', 'string', 'max:255', 'unique:categories,slug'.($categoryId ? ','.$categoryId : '')],
            'description' => ['nullable', 'string'],
            'parent_id'   => ['nullable', 'integer', 'exists:categories,id'],
            'sort'        => ['nullable', 'integer'],
            'is_active'   => ['nullable', 'boolean'],
        ];
    }
}
