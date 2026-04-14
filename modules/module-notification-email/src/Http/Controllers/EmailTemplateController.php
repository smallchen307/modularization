<?php

namespace Modules\Email\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Email\Actions\UpsertEmailTemplate;
use Modules\Email\Http\Requests\EmailTemplateRequest;
use Modules\Email\Models\EmailTemplate;

class EmailTemplateController extends Controller
{
    public function __construct(
        private readonly UpsertEmailTemplate $upsert,
    ) {}

    public function index(): JsonResponse
    {
        $templates = EmailTemplate::orderBy('slug')->get();

        return ApiResponse::list($templates->all(), $templates->count());
    }

    public function show(int $id): JsonResponse
    {
        $template = EmailTemplate::find($id);

        if ($template === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "Email template [{$id}] not found.",
                404,
            );
        }

        return ApiResponse::ok(['item' => $template]);
    }

    public function store(EmailTemplateRequest $request): JsonResponse
    {
        $template = $this->upsert->handle(null, $request->validated());

        return response()->json(['item' => $template], 201);
    }

    public function update(EmailTemplateRequest $request, int $id): JsonResponse
    {
        $template = $this->upsert->handle($id, $request->validated());

        return ApiResponse::ok(['item' => $template]);
    }

    public function destroy(int $id): JsonResponse
    {
        $template = EmailTemplate::find($id);

        if ($template === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "Email template [{$id}] not found.",
                404,
            );
        }

        $template->delete();

        return ApiResponse::ok(['deleted' => true]);
    }
}
