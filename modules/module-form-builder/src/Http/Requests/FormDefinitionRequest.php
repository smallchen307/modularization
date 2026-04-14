<?php

namespace Modules\FormBuilder\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\FormBuilder\Models\FormField;

class FormDefinitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization is enforced at the route level via middleware.
        return true;
    }

    public function rules(): array
    {
        $definitionId = $this->route('id');

        return [
            'form_key'                          => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9][a-z0-9_\-]*$/',
                'unique:form_definitions,form_key'.($definitionId ? ','.$definitionId : ''),
            ],
            'name'                              => ['required', 'string', 'max:255'],
            'description'                       => ['nullable', 'string'],
            'is_active'                         => ['nullable', 'boolean'],
            'redirect_url'                      => ['nullable', 'url', 'max:500'],
            'notification_emails'               => ['nullable', 'array'],
            'notification_emails.*'             => ['email'],
            // At least one field is required on create; on update fields can be empty array.
            'fields'                            => ['required', 'array', 'min:1'],
            'fields.*.field_key'                => ['required', 'string', 'max:100', 'regex:/^[a-z0-9][a-z0-9_\-]*$/', 'distinct'],
            'fields.*.label'                    => ['required', 'string', 'max:255'],
            'fields.*.type'                     => ['required', 'string', 'in:'.implode(',', FormField::TYPES)],
            'fields.*.options'                  => ['nullable', 'array'],
            'fields.*.is_required'              => ['nullable', 'boolean'],
            'fields.*.sort'                     => ['nullable', 'integer'],
            'fields.*.validation_rules'         => ['nullable', 'array'],
        ];
    }
}
