<?php

namespace Modules\Form\Actions;

use App\Core\EventBus;
use Modules\Form\Models\Form;

class UpsertForm
{
    /**
     * Create or update a form. Emits form.created on creation, form.updated
     * on update only when the model has dirty attributes.
     */
    public function handle(?int $id, array $data): Form
    {
        if ($id === null) {
            return $this->create($data);
        }

        return $this->update($id, $data);
    }

    private function create(array $data): Form
    {
        /** @var Form $form */
        $form = Form::create($data);

        EventBus::emit('form.created', ['form_id' => $form->id, 'slug' => $form->slug]);

        return $form;
    }

    private function update(int $id, array $data): Form
    {
        /** @var Form $form */
        $form = Form::findOrFail($id);

        $dirty = $this->isActuallyDirty($form, $data);

        $form->fill($data);
        $form->save();

        if ($dirty) {
            EventBus::emit('form.updated', ['form_id' => $form->id, 'slug' => $form->slug]);
        }

        return $form;
    }

    /**
     * Determine whether any of the incoming attributes differ from the persisted
     * values. Comparison is done by serialising both sides through json_encode
     * to handle JSON-cast fields (schema, notify_emails) and boolean normalisation.
     *
     * @param  array<string, mixed>  $data
     */
    private function isActuallyDirty(Form $form, array $data): bool
    {
        // Reload from DB so that all attributes reflect their stored representations.
        $fresh = $form->fresh();

        if ($fresh === null) {
            return true;
        }

        foreach ($data as $key => $value) {
            // Use the cast attribute value from the freshly loaded model so we
            // compare PHP-layer values (arrays for JSON fields, bools for booleans, etc.)
            $storedValue = $fresh->getAttribute($key);

            if (json_encode($value) !== json_encode($storedValue)) {
                return true;
            }
        }

        return false;
    }
}
