<?php

namespace Modules\Faq\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Auth and permission checks are applied at the route level.
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'exists:faq_categories,id'],
            'question'    => ['required', 'string', 'max:500'],
            'answer'      => ['required', 'string'],
            'is_active'   => ['nullable', 'boolean'],
            'sort'        => ['nullable', 'integer'],
            'locale'      => ['nullable', 'string', 'max:20'],
        ];
    }
}
