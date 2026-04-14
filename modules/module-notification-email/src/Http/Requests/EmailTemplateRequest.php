<?php

namespace Modules\Email\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EmailTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $slugUnique = 'unique:email_templates,slug';

        // On update, exclude the current record from the uniqueness check.
        if ($this->route('id') !== null) {
            $slugUnique .= ','.$this->route('id');
        }

        return [
            'slug'      => ['required', 'string', 'max:255', 'regex:/^[a-z0-9][a-z0-9_\-]*$/', $slugUnique],
            'name'      => ['required', 'string', 'max:255'],
            'subject'   => ['required', 'string', 'max:500'],
            'body_html' => ['required', 'string'],
            'variables' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
