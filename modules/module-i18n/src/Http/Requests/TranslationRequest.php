<?php

namespace Modules\I18n\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\I18n\Models\Translation;

class TranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Auth guard and permission check are applied at route level.
        return true;
    }

    public function rules(): array
    {
        return [
            'translatable_type' => ['nullable', 'string', 'max:255'],
            'translatable_id'   => ['nullable', 'integer'],
            'locale'            => ['required', 'string', 'in:'.implode(',', Translation::SUPPORTED_LOCALES)],
            'namespace'         => ['string', 'max:100'],
            'key'               => ['required', 'string', 'max:255'],
            'value'             => ['required', 'string'],
        ];
    }
}
