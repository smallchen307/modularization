<?php

namespace Modules\Inapp\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use Modules\Inapp\Models\Notification;

class MarkAsRead
{
    /**
     * Mark a single notification as read, enforcing ownership.
     *
     * @throws DomainException when the notification does not exist or belongs to another user
     */
    public function execute(int $notificationId, int $actingUserId): Notification
    {
        $notification = Notification::find($notificationId);

        if ($notification === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "Notification [{$notificationId}] not found.",
                404,
            );
        }

        if ($notification->user_id !== $actingUserId) {
            throw new DomainException(
                ErrorCodes::FORBIDDEN,
                'You do not have permission to mark this notification as read.',
                403,
            );
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return $notification->fresh();
    }

    /**
     * Mark all notifications for the given user as read.
     */
    public function markAllForUser(int $userId): int
    {
        return Notification::where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
