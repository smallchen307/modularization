<?php

namespace Modules\Settings\Services;

use Modules\Settings\Models\Setting;

/**
 * Singleton service that provides typed read/write access to the settings table.
 * All values are stored as plain strings; this service handles bidirectional casting.
 */
class SettingsStore
{
    /**
     * Retrieve a single setting by key, cast to its declared type.
     * Returns $default when the key does not exist.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $setting = Setting::where('key', $key)->first();

        if ($setting === null) {
            return $default;
        }

        return $this->castValue($setting->value, $setting->type);
    }

    /**
     * Retrieve multiple settings at once.
     * Returns an associative array of key => castedValue.
     * Missing keys are omitted from the result.
     */
    public function getMany(array $keys): array
    {
        $rows = Setting::whereIn('key', $keys)->get();

        return $this->toKeyValueMap($rows);
    }

    /**
     * Persist a setting.  If the key already exists it is updated; otherwise a new row is inserted.
     * The value is reverse-cast to a string before storage.
     */
    public function set(
        string $key,
        mixed $value,
        string $type = 'string',
        ?string $group = null,
        bool $isPublic = false
    ): void {
        $stored = $this->reversecast($value, $type);

        Setting::updateOrCreate(
            ['key' => $key],
            [
                'value'     => $stored,
                'type'      => $type,
                'group'     => $group,
                'is_public' => $isPublic,
            ]
        );
    }

    /**
     * Convert a collection / array of Setting model rows into a key => castedValue map.
     */
    public function toKeyValueMap(iterable $rows): array
    {
        $map = [];

        foreach ($rows as $row) {
            $map[$row->key] = $this->castValue($row->value, $row->type);
        }

        return $map;
    }

    // ------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------

    /**
     * Cast a raw string value to the PHP type indicated by $type.
     */
    public function castValue(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'int'   => (int) $value,
            'float' => (float) $value,
            'bool'  => ($value === '1' || $value === 'true'),
            'json'  => json_decode($value, true),
            default => (string) $value,
        };
    }

    /**
     * Convert a typed PHP value back to a plain string for database storage.
     * Strict semantic coercion: bool only accepts real bools or
     * '0'/'1'/'true'/'false'; json only accepts arrays/objects (string
     * payloads are decoded once before re-encoding to avoid double-encoding).
     */
    public function reversecast(mixed $value, string $type): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'bool' => $this->coerceBool($value),
            'json' => $this->coerceJson($value),
            'int' => (string) (int) $value,
            'float' => (string) (float) $value,
            default => (string) $value,
        };
    }

    private function coerceBool(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) && ($value === 0 || $value === 1)) {
            return (string) $value;
        }
        if (is_string($value)) {
            $normalised = strtolower(trim($value));
            if (in_array($normalised, ['1', 'true'], true)) {
                return '1';
            }
            if (in_array($normalised, ['0', 'false', ''], true)) {
                return '0';
            }
        }
        throw new \InvalidArgumentException("bool setting requires real bool or 0/1/true/false; got ".json_encode($value));
    }

    private function coerceJson(mixed $value): string
    {
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if (is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if (is_string($value)) {
            // Decode-once-then-re-encode prevents double-encoded JSON strings.
            $decoded = json_decode($value, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \InvalidArgumentException('json setting payload is not valid JSON');
            }

            return json_encode($decoded, JSON_UNESCAPED_UNICODE);
        }
        throw new \InvalidArgumentException('json setting requires array/object/JSON string');
    }
}
