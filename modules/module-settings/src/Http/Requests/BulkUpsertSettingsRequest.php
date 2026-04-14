<?php

namespace Modules\Settings\Http\Requests;

use App\Core\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validates a flat key=>value map for bulk upsert.
 * Each key must be a non-empty string; values may be scalar or array (for json type).
 */
class BulkUpsertSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [];

        foreach (array_keys($this->all()) as $key) {
            // Allow any scalar or null value; arrays will be json-encoded.
            $rules[$key] = ['present'];
        }

        return $rules;
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            ApiResponse::validationError($validator->errors()->toArray())
        );
    }

    /**
     * Return the raw key=>value pairs as validated data.
     */
    public function validated($key = null, $default = null): mixed
    {
        $data = parent::validated($key, $default);

        if ($key !== null) {
            return $data;
        }

        return $data;
    }
}
