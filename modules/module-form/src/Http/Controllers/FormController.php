<?php

namespace Modules\Form\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Form\Actions\UpsertForm;
use Modules\Form\Http\Requests\FormRequest;
use Modules\Form\Models\Form;

class FormController extends Controller
{
    // ------------------------------------------------------------------
    // Admin endpoints (auth:sanctum)
    // ------------------------------------------------------------------

    /** List all forms with QueryFilter support (can:forms:view). */
    public function index(\Illuminate\Http\Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);

        $query = Form::query();

        $qf->apply($query, [
            'searchable'  => ['name', 'slug'],
            'sortable'    => ['id', 'slug', 'name', 'is_active', 'created_at'],
            'filterable'  => ['is_active'],
            'defaultSort' => [['field' => 'created_at', 'dir' => 'desc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }

    /** Create a new form (can:forms:manage). */
    public function store(FormRequest $request): JsonResponse
    {
        $form = (new UpsertForm)->handle(null, $request->validated());

        return ApiResponse::ok(['item' => $form])->setStatusCode(201);
    }

    /** Update an existing form by slug (can:forms:manage). */
    public function update(FormRequest $request, string $slug): JsonResponse
    {
        $form = Form::where('slug', $slug)->firstOrFail();

        $updated = (new UpsertForm)->handle($form->id, $request->validated());

        return ApiResponse::ok(['item' => $updated]);
    }

    /** Delete a form by slug (can:forms:manage). */
    public function destroy(string $slug): JsonResponse
    {
        $form = Form::where('slug', $slug)->firstOrFail();
        $id   = $form->id;
        $formSlug = $form->slug;

        $form->delete();

        EventBus::emit('form.deleted', ['form_id' => $id, 'slug' => $formSlug]);

        return ApiResponse::ok(['deleted' => true]);
    }
}
