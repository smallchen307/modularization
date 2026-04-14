<?php

namespace Modules\Tracking\Actions;

use App\Core\EventBus;
use Modules\Tracking\Models\TrackingSlot;

class DeleteTrackingSlot
{
    /**
     * Delete a tracking slot and emit tracking_slot.deleted.
     */
    public function handle(int $id): void
    {
        /** @var TrackingSlot $record */
        $record = TrackingSlot::findOrFail($id);

        $record->delete();

        EventBus::emit('tracking_slot.deleted', [
            'tracking_slot_id' => $id,
        ]);
    }
}
