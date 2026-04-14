<?php

namespace Modules\Seo\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpsertSeoRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Auth guard and permission check are applied at route / controller level.
        return true;
    }

    public function rules(): array
    {
        return [
            'title'            => ['required', 'string', 'max:180'],
            'description'      => ['nullable', 'string', 'max:500'],
            'og_image_file_id' => ['nullable', 'integer'],
            // Restrict canonical_url to http/https to avoid ftp:// / data: / file://
            'canonical_url'    => ['nullable', 'url:http,https'],
            'locale'           => ['nullable', 'string', 'min:2', 'max:10'],
        ];
    }
}
