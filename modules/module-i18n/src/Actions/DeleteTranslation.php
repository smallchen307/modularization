<?php

namespace Modules\I18n\Actions;

use App\Core\EventBus;
use Modules\I18n\Models\Translation;

class DeleteTranslation
{
    /**
     * Delete a translation row and emit translation.deleted.
     */
    public function handle(int $id): void
    {
        /** @var Translation $record */
        $record = Translation::findOrFail($id);

        $record->delete();

        EventBus::emit('translation.deleted', [
            'translation_id' => $id,
        ]);
    }
}
