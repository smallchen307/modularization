<?php

namespace Modules\Inapp\Http\Controllers;

use App\Core\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Inapp\Http\Requests\SendNotificationRequest;
use Modules\Inapp\Services\InappDispatcher;

class AdminNotificationController extends Controller
{
    public function __construct(
        private readonly InappDispatcher $dispatcher,
    ) {}

    /**
     * POST /admin/notifications
     * Manually dispatches an in-app notification to a target user.
     */
    public function send(SendNotificationRequest $request): JsonResponse
    {
        $data = $request->validated();

        $notification = $this->dispatcher->sendToUser(
            userId:      (int) $data['user_id'],
            title:       $data['title'],
            body:        $data['body'] ?? null,
            type:        $data['type'] ?? 'general',
            link:        $data['link'] ?? null,
        );

        return response()->json(['item' => $notification], 201);
    }
}
