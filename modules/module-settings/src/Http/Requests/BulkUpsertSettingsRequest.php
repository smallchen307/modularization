<?php

namespace Modules\Settings\Http\Requests;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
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

    /** Conservative key format that round-trips safely through DELETE /{key}. */
    public const KEY_REGEX = '/^[a-z0-9][a-z0-9_.\-:]{0,99}$/';

    public function rules(): array
    {
        $rules = [];

        foreach (array_keys($this->all()) as $key) {
            if (! is_string($key) || ! preg_match(self::KEY_REGEX, $key)) {
                throw new DomainException(
                    ErrorCodes::VALIDATION_FAILED,
                    "Setting key '{$key}' must match ".self::KEY_REGEX,
                    422
                );
            }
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
