<?php

namespace Modules\Form\Http\Requests;

use Illuminate\Foundation\Http\FormRequest as BaseFormRequest;

class FormRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        // Auth and permission checks are enforced at the route level.
        return true;
    }

    public function rules(): array
    {
        return [
            'slug'              => ['required', 'string', 'max:255', 'regex:/^[a-z0-9][a-z0-9_\-]*$/'],
            'name'              => ['required', 'string', 'max:255'],
            'description'       => ['nullable', 'string'],
            'schema'            => ['nullable', 'array'],
            'schema.*.name'     => ['required_with:schema', 'string', 'max:100'],
            'schema.*.type'     => ['required_with:schema', 'string', 'in:text,email,number,textarea,select,checkbox,radio,date'],
            'schema.*.required' => ['nullable', 'boolean'],
            'schema.*.max'      => ['nullable', 'integer', 'min:1'],
            'schema.*.label'    => ['nullable', 'string', 'max:255'],
            'schema.*.options'  => ['nullable', 'array'],
            'notify_emails'     => ['nullable', 'array'],
            'notify_emails.*'   => ['email'],
            'is_active'         => ['nullable', 'boolean'],
        ];
    }
}
