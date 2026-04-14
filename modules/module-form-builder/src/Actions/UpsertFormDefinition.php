<?php

namespace Modules\FormBuilder\Actions;

use App\Core\EventBus;
use Illuminate\Support\Facades\DB;
use Modules\FormBuilder\Models\FormDefinition;
use Modules\FormBuilder\Models\FormField;

/**
 * Creates or updates a FormDefinition with its nested fields atomically.
 * Fields are always rebuilt (delete + insert) on update to avoid partial
 * state when the caller reorders or removes fields.
 */
class UpsertFormDefinition
{
    public function handle(?int $id, array $data, ?int $actingUserId = null): FormDefinition
    {
        if ($id === null) {
            return $this->create($data, $actingUserId);
        }

        return $this->update($id, $data);
    }

    private function create(array $data, ?int $actingUserId): FormDefinition
    {
        $fields = $data['fields'] ?? [];
        unset($data['fields']);

        if ($actingUserId !== null && ! isset($data['created_by'])) {
            $data['created_by'] = $actingUserId;
        }

        return DB::transaction(function () use ($data, $fields) {
            $definition = FormDefinition::create($data);

            $this->insertFields($definition->id, $fields);

            EventBus::emit('form_builder.created', [
                'form_definition_id' => $definition->id,
                'form_key'           => $definition->form_key,
            ]);

            return $definition->load('fields');
        });
    }

    private function update(int $id, array $data): FormDefinition
    {
        /** @var FormDefinition $definition */
        $definition = FormDefinition::findOrFail($id);

        $fields = $data['fields'] ?? [];
        unset($data['fields']);

        return DB::transaction(function () use ($definition, $data, $fields) {
            $previousFields = $this->canonicalFields($definition->fields);

            $definition->fill($data);
            $parentDirty = $definition->isDirty();
            $definition->save();

            // Always rebuild fields so sort + key changes are reflected exactly.
            FormField::where('form_id', $definition->id)->delete();
            $this->insertFields($definition->id, $fields);

            $newFields = $this->canonicalFields($definition->load('fields')->fields);
            $fieldsDirty = $previousFields !== $newFields;

            if ($parentDirty || $fieldsDirty) {
                EventBus::emit('form_builder.updated', [
                    'form_definition_id' => $definition->id,
                    'form_key' => $definition->form_key,
                    'fields_changed' => $fieldsDirty,
                ]);
            }

            return $definition;
        });
    }

    /** Canonical comparable representation for dirty detection on nested fields. */
    private function canonicalFields($collection): array
    {
        return collect($collection)
            ->map(fn ($f) => [
                'field_key' => $f->field_key,
                'label' => $f->label,
                'type' => $f->type,
                'options' => $f->options,
                'is_required' => (bool) $f->is_required,
                'sort' => (int) $f->sort,
                'validation_rules' => $f->validation_rules,
            ])
            ->sortBy('field_key')
            ->values()
            ->all();
    }

    private function insertFields(int $formId, array $fields): void
    {
        foreach ($fields as $index => $fieldData) {
            FormField::create(array_merge($fieldData, [
                'form_id' => $formId,
                'sort'    => $fieldData['sort'] ?? $index,
            ]));
        }
    }
}
