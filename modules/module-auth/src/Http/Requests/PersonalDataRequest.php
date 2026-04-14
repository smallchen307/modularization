<?php

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * FR-AUTH-014 二次密碼驗證 request for export / delete personal data.
 */
class PersonalDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password_confirmation' => ['required', 'string'],
        ];
    }
}
