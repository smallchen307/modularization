<?php

namespace Modules\Tracking\Actions;

use App\Core\EventBus;
use Modules\Tracking\Models\TrackingSlot;

class UpsertTrackingSlot
{
    /**
     * Create or update a tracking slot.
     * Emits tracking_slot.updated only when at least one attribute actually changed.
     */
    public function handle(?int $id, array $data): TrackingSlot
    {
        if ($id === null) {
            $record = TrackingSlot::create($data);

            EventBus::emit('tracking_slot.updated', [
                'tracking_slot_id' => $record->id,
                'action'           => 'created',
            ]);

            return $record;
        }

        /** @var TrackingSlot $record */
        $record = TrackingSlot::findOrFail($id);

        $fillable = collect($data)
            ->only(['name', 'slot', 'code', 'is_active', 'sort'])
            ->all();

        $record->fill($fillable);

        $dirty = $record->isDirty();

        $record->save();

        if ($dirty) {
            EventBus::emit('tracking_slot.updated', [
                'tracking_slot_id' => $record->id,
                'action'           => 'updated',
            ]);
        }

        return $record;
    }
}
