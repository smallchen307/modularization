<?php

namespace Modules\File\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\File\Actions\UploadFile;

class UploadFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Auth guard is applied at route level (auth:sanctum middleware)
        return true;
    }

    public function rules(): array
    {
        // Size and MIME enforcement happen in UploadFile action to return correct
        // domain error codes (FILE_TOO_LARGE=413, FILE_TYPE_NOT_ALLOWED=415).
        // FormRequest only ensures the field is present and is a valid upload.
        return [
            'file' => [
                'required',
                'file',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'A file is required.',
            'file.file'     => 'The uploaded value must be a file.',
        ];
    }
}
