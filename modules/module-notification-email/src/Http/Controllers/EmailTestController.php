<?php

namespace Modules\Email\Http\Controllers;

use App\Core\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Email\Actions\SendTestEmail;

class EmailTestController extends Controller
{
    public function __construct(
        private readonly SendTestEmail $sendTest,
    ) {}

    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'to'            => ['required', 'email'],
            'template_slug' => ['nullable', 'string'],
            'vars'          => ['nullable', 'array'],
        ]);

        $log = $this->sendTest->handle(
            $validated['to'],
            $validated['template_slug'] ?? null,
            $validated['vars'] ?? [],
        );

        return ApiResponse::ok(['log' => $log]);
    }
}
