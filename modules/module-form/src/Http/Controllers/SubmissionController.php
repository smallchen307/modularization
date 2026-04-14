<?php

namespace Modules\Form\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Form\Actions\SubmitForm;
use Modules\Form\Models\Form;

class SubmissionController extends Controller
{
    // ------------------------------------------------------------------
    // Public endpoint (no auth, rate-limited)
    // ------------------------------------------------------------------

    /**
     * Accept a public form submission. Rate-limited to 5 requests per minute per IP.
     * Validates the payload against the form schema before persisting.
     */
    public function submit(Request $request, string $slug): JsonResponse
    {
        $form = Form::where('slug', $slug)->first();

        if ($form === null) {
            return ApiResponse::error(ErrorCodes::RESOURCE_NOT_FOUND, 'Form not found.', 404);
        }

        if (! $form->is_active) {
            return ApiResponse::error(ErrorCodes::FORBIDDEN, 'This form is not accepting submissions.', 403);
        }

        $action = new SubmitForm;
        $errors = $action->validateAgainstSchema($form->schema ?? [], $request->all());

        if (! empty($errors)) {
            return ApiResponse::validationError($errors);
        }

        try {
            $submission = $action->handle($form, $request->all(), $request);
        } catch (DomainException $e) {
            if ($e->errorCode === ErrorCodes::VALIDATION_FAILED) {
                return ApiResponse::validationError([]);
            }
            return ApiResponse::error($e->errorCode, $e->getMessage(), $e->httpStatus);
        }

        return response()->json([
            'submission_id' => $submission->id,
            'status'        => 'received',
        ], 201);
    }

    // ------------------------------------------------------------------
    // Admin endpoint (auth:sanctum + can:forms:view)
    // ------------------------------------------------------------------

    /**
     * List submissions for a specific form slug with QueryFilter sort/page support.
     */
    public function index(Request $request, string $slug): JsonResponse
    {
        $form = Form::where('slug', $slug)->firstOrFail();

        $qf    = QueryFilter::fromRequest($request);
        $query = $form->submissions()->getQuery();

        $qf->apply($query, [
            'sortable'    => ['id', 'submitted_at', 'submitted_by'],
            'filterable'  => ['submitted_by'],
            'defaultSort' => [['field' => 'submitted_at', 'dir' => 'desc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }
}
