<?php

namespace Modules\I18n\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Modules\I18n\Models\Translation;

class UpsertTranslation
{
    /** Sentinel values matching the migration defaults. */
    public const GLOBAL_TYPE = '_global';

    public const GLOBAL_ID = 0;

    public function handle(?int $id, array $data): Translation
    {
        $data['translatable_type'] = $data['translatable_type'] ?? self::GLOBAL_TYPE;
        $data['translatable_id'] = $data['translatable_id'] ?? self::GLOBAL_ID;

        if ($id === null) {
            // Explicit duplicate guard so the composite unique index becomes a
            // last-line defence rather than the surface error (FR-I18N-008).
            $exists = Translation::where([
                'locale' => $data['locale'],
                'namespace' => $data['namespace'] ?? 'common',
                'key' => $data['key'],
                'translatable_type' => $data['translatable_type'],
                'translatable_id' => $data['translatable_id'],
            ])->exists();

            if ($exists) {
                throw new DomainException(ErrorCodes::CONFLICT, '翻譯 key 已存在', 409);
            }

            $record = Translation::create($data);

            EventBus::emit('translation.updated', [
                'translation_id' => $record->id,
                'action' => 'created',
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
                'action' => 'updated',
            ]);
        }

        return $record;
    }
}
