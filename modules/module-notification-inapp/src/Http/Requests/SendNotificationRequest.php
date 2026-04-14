<?php

namespace Modules\Inapp\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'min:1', 'exists:users,id'],
            'title'   => ['required', 'string', 'max:255'],
            'body'    => ['nullable', 'string'],
            'type'    => ['nullable', 'string', 'max:64'],
            'link'    => ['nullable', 'string', 'max:1024'],
        ];
    }
}
