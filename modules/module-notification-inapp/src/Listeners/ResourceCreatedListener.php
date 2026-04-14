<?php

namespace Modules\Inapp\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;

class ResourceCreatedListener
{
    public function __invoke(EventEnvelope $envelope): void
    {
        // Stub: log the event for observability; full admin-notification
        // logic requires knowing which resource type maps to which admin users,
        // which is project-specific configuration outside this module's scope.
        Log::info('Inapp\ResourceCreatedListener: resource.created received', [
            'payload' => $envelope->payload,
        ]);
    }
}
