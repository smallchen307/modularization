<?php

namespace Modules\Line\Http\Controllers;

use App\Core\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Line\Actions\SendTestLineMessage;

class LineTestController extends Controller
{
    public function __construct(
        private readonly SendTestLineMessage $sendTest,
    ) {}

    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recipient_line_id' => ['required', 'string'],
            'message'           => ['required', 'string'],
            'user_id'           => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $message = $this->sendTest->handle(
            $validated['recipient_line_id'],
            $validated['message'],
            $validated['user_id'] ?? null,
        );

        return ApiResponse::ok(['message' => $message]);
    }
}
