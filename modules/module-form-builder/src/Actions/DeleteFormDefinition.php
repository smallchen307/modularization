<?php

namespace Modules\FormBuilder\Actions;

use App\Core\EventBus;
use Modules\FormBuilder\Models\FormDefinition;

class DeleteFormDefinition
{
    /**
     * Permanently deletes a FormDefinition (fields cascade via FK) and emits
     * form_builder.deleted.
     */
    public function handle(int $id): void
    {
        /** @var FormDefinition $definition */
        $definition = FormDefinition::findOrFail($id);

        $formKey = $definition->form_key;

        $definition->delete();

        EventBus::emit('form_builder.deleted', [
            'form_definition_id' => $id,
            'form_key'           => $formKey,
        ]);
    }
}
