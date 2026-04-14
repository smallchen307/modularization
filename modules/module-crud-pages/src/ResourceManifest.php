<?php

namespace Modules\Crud;

use Illuminate\Database\Eloquent\Model;

/**
 * Describes one CRUD resource (Ch.7.2 manifest).
 *
 * FR-CRUD-008/009: manifest auto-derives view/create/update/delete permissions
 * and drives generic CRUD pages + API.
 */
readonly class ResourceManifest
{
    /**
     * @param  array<string, array{type:string, required?:bool, searchable?:bool, sortable?:bool, filterable?:bool, fillable?:bool, rules?:array<int,string>}>  $fields
     * @param  array<int, array{field:string, dir:string}>  $defaultSort
     */
    public function __construct(
        public string $resourceKey,
        public string $label,
        public string $modelClass,
        public array $fields,
        public array $defaultSort = [['field' => 'id', 'dir' => 'desc']],
        public int $perPage = 20,
    ) {}

    public function model(): Model
    {
        return new $this->modelClass;
    }

    /** @return array<int, string> */
    public function fillable(): array
    {
        return array_keys(array_filter(
            $this->fields,
            fn ($spec) => ($spec['fillable'] ?? true) === true,
        ));
    }

    /** @return array<int, string> */
    public function searchable(): array
    {
        return array_keys(array_filter(
            $this->fields,
            fn ($spec) => ! empty($spec['searchable']),
        ));
    }

    /** @return array<int, string> */
    public function sortable(): array
    {
        return array_keys(array_filter(
            $this->fields,
            fn ($spec) => ! empty($spec['sortable']),
        ));
    }

    /** @return array<int, string> */
    public function filterable(): array
    {
        return array_keys(array_filter(
            $this->fields,
            fn ($spec) => ! empty($spec['filterable']),
        ));
    }

    /**
     * Validation rules.
     * - create: required fields get 'required', optional fields get 'nullable'.
     * - update: every field becomes 'sometimes' (optional); when provided,
     *   non-required fields additionally allow null.
     * Custom rules supplied in field spec are preserved but de-duplicated
     * against the required/nullable/sometimes modifiers we manage here.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(bool $forUpdate = false): array
    {
        $managed = ['required', 'nullable', 'sometimes'];
        $out = [];

        foreach ($this->fields as $name => $spec) {
            $custom = array_values(array_diff($spec['rules'] ?? [], $managed));
            $required = ! empty($spec['required']);

            if ($forUpdate) {
                $modifier = $required ? ['sometimes', 'required'] : ['sometimes', 'nullable'];
            } else {
                $modifier = $required ? ['required'] : ['nullable'];
            }

            $out[$name] = array_merge($modifier, $custom);
        }

        return $out;
    }

    /**
     * FR-CRUD-009 derives view/create/update/delete; `:export` is added so
     * module-export-csv's `can:<resource>:export` gate shows up in the
     * permission catalog exposed by module-rbac-basic.
     */
    public function permissionKeys(): array
    {
        return [
            "{$this->resourceKey}:view",
            "{$this->resourceKey}:create",
            "{$this->resourceKey}:update",
            "{$this->resourceKey}:delete",
            "{$this->resourceKey}:export",
        ];
    }
}
