<?php

namespace Modules\Inapp\Services;

use App\Core\EventBus;
use Modules\Inapp\Models\Notification;

class InappDispatcher
{
    /**
     * Persist an in-app notification row and emit notification_inapp.sent.
     */
    public function sendToUser(
        int $userId,
        string $title,
        ?string $body = null,
        ?string $type = 'general',
        ?string $link = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
    ): Notification {
        $notification = Notification::create([
            'user_id'      => $userId,
            'title'        => $title,
            'body'         => $body,
            'type'         => $type ?? 'general',
            'link'         => $link,
            'related_type' => $relatedType,
            'related_id'   => $relatedId,
        ]);

        $preview = $body !== null ? mb_substr($body, 0, 100) : null;

        EventBus::emit('notification_inapp.sent', [
            'notification_id' => $notification->id,
            'user_id'         => $userId,
            'title'           => $title,
            'body'            => $preview,
        ]);

        return $notification;
    }
}
