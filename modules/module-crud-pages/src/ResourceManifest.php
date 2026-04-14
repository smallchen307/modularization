<?php

namespace Modules\Crud;

use Illuminate\Database\Eloquent\Model;

/**
 * Describes one CRUD resource (Ch.7.2 manifest):
 *   - resourceKey   → URL slug, e.g. 'customers'
 *   - label         → display name
 *   - modelClass    → Eloquent class
 *   - fields        → [name => FieldSpec]
 *   - defaultSort   → [[field, dir]]
 *   - perPage       → pagination default
 *
 * FR-CRUD-008/009: manifest auto-derives view/create/update/delete permissions.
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
     * Validation rules for create (required) or update (sometimes).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(bool $forUpdate = false): array
    {
        $out = [];
        foreach ($this->fields as $name => $spec) {
            $rules = $spec['rules'] ?? [];
            if ($forUpdate) {
                array_unshift($rules, 'sometimes');
            } elseif (! empty($spec['required'])) {
                array_unshift($rules, 'required');
            } else {
                array_unshift($rules, 'nullable');
            }
            $out[$name] = $rules;
        }

        return $out;
    }

    /** FR-CRUD-009: auto-derive RBAC permission keys for this resource. */
    public function permissionKeys(): array
    {
        return [
            "{$this->resourceKey}:view",
            "{$this->resourceKey}:create",
            "{$this->resourceKey}:update",
            "{$this->resourceKey}:delete",
        ];
    }
}
