<?php

namespace Modules\FormBuilder\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\FormBuilder\Actions\DeleteFormDefinition;
use Modules\FormBuilder\Actions\UpsertFormDefinition;
use Modules\FormBuilder\Http\Requests\FormDefinitionRequest;
use Modules\FormBuilder\Models\FormDefinition;

class FormDefinitionController extends Controller
{
    // ------------------------------------------------------------------
    // Public endpoints
    // ------------------------------------------------------------------

    /**
     * Returns the form schema (definition + fields) for the given form_key.
     * Used by frontend to render a dynamic form without authentication.
     */
    public function publicShow(string $formKey): JsonResponse
    {
        $definition = FormDefinition::with('fields')
            ->where('form_key', $formKey)
            ->where('is_active', true)
            ->first();

        if ($definition === null) {
            throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, 'Form definition not found', 404);
        }

        return ApiResponse::ok(['item' => $this->publicDto($definition)]);
    }

    /**
     * Public DTO never leaks notification_emails or created_by — those
     * are admin-only metadata and would expose recipient lists or PII.
     */
    private function publicDto(FormDefinition $definition): array
    {
        return [
            'form_key' => $definition->form_key,
            'name' => $definition->name,
            'description' => $definition->description,
            'is_active' => (bool) $definition->is_active,
            'redirect_url' => $definition->redirect_url,
            'fields' => $definition->fields->map(fn ($f) => [
                'field_key' => $f->field_key,
                'label' => $f->label,
                'type' => $f->type,
                'options' => $f->options,
                'is_required' => (bool) $f->is_required,
                'sort' => (int) $f->sort,
                'validation_rules' => $f->validation_rules,
            ])->values()->all(),
        ];
    }

    // ------------------------------------------------------------------
    // Admin endpoints (auth:sanctum + can:form_builder:manage)
    // ------------------------------------------------------------------

    public function adminList(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);

        $query = FormDefinition::query()->with('fields');

        $qf->apply($query, [
            'searchable'  => ['name', 'form_key'],
            'sortable'    => ['id', 'name', 'form_key', 'is_active', 'created_at'],
            'filterable'  => ['is_active'],
            'defaultSort' => [['field' => 'created_at', 'dir' => 'desc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }

    public function adminShow(int $id): JsonResponse
    {
        $definition = FormDefinition::with('fields')->findOrFail($id);

        return ApiResponse::ok(['item' => $definition]);
    }

    public function store(FormDefinitionRequest $request): JsonResponse
    {
        $definition = (new UpsertFormDefinition)->handle(
            null,
            $request->validated(),
            $request->user()?->id,
        );

        return ApiResponse::ok(['item' => $definition]);
    }

    public function update(FormDefinitionRequest $request, int $id): JsonResponse
    {
        $definition = (new UpsertFormDefinition)->handle($id, $request->validated());

        return ApiResponse::ok(['item' => $definition]);
    }

    public function destroy(int $id): JsonResponse
    {
        (new DeleteFormDefinition)->handle($id);

        return ApiResponse::ok(['deleted' => true]);
    }

    /**
     * Lists submissions for a given form_definition id.
     * Delegates to form_submissions table managed by module-form when present;
     * returns an empty list if the table does not exist (module-form not installed).
     */
    public function submissions(Request $request, int $id): JsonResponse
    {
        $definition = FormDefinition::findOrFail($id);

        if (! \Illuminate\Support\Facades\Schema::hasTable('form_submissions')) {
            return ApiResponse::list([], 0);
        }

        $qf = QueryFilter::fromRequest($request);

        $query = \Illuminate\Support\Facades\DB::table('form_submissions')
            ->where('form_id', $definition->id)
            ->orderBy('submitted_at', 'desc');

        $total = $query->count();
        $items = $query->forPage($qf->page, $qf->perPage)->get()->toArray();

        return ApiResponse::list((array) $items, $total);
    }
}
