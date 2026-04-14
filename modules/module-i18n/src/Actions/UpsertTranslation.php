<?php

namespace Modules\I18n\Actions;

use App\Core\EventBus;
use Modules\I18n\Models\Translation;

class UpsertTranslation
{
    /**
     * Create or update a translation row.
     * Emits translation.updated only when a value actually changes.
     */
    public function handle(?int $id, array $data): Translation
    {
        if ($id === null) {
            $record = Translation::create($data);

            EventBus::emit('translation.updated', [
                'translation_id' => $record->id,
                'action'         => 'created',
            ]);

            return $record;
        }

        /** @var Translation $record */
        $record = Translation::findOrFail($id);

        $fillable = collect($data)
            ->only(['translatable_type', 'translatable_id', 'locale', 'namespace', 'key', 'value'])
            ->all();

        $record->fill($fillable);

        $dirty = $record->isDirty();

        $record->save();

        if ($dirty) {
            EventBus::emit('translation.updated', [
                'translation_id' => $record->id,
                'action'         => 'updated',
            ]);
        }

        return $record;
    }
}
