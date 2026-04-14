<?php

namespace Modules\Crud\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Modules\Crud\Actions\CreateResource;
use Modules\Crud\Actions\DeleteResource;
use Modules\Crud\Actions\UpdateResource;
use Modules\Crud\ResourceManifest;
use Modules\Crud\ResourceRegistry;

/**
 * Generic CRUD driven by ResourceManifest. One controller serves every
 * registered resourceKey; field-level rules and RBAC permissions are
 * derived from the manifest (FR-CRUD-005..010).
 */
class ResourceController extends Controller
{
    public function index(Request $request, string $resourceKey): JsonResponse
    {
        $manifest = $this->manifest($resourceKey);
        $this->authorize($request, $manifest, 'view');

        $qf = QueryFilter::fromRequest($request, defaultPerPage: $manifest->perPage);
        $query = $manifest->model()->newQuery();

        $paginator = $qf->apply($query, [
            'searchable' => $manifest->searchable(),
            'sortable' => $manifest->sortable(),
            'filterable' => $manifest->filterable(),
            'defaultSort' => $manifest->defaultSort,
        ])->paginate($qf->perPage);

        return ApiResponse::list($paginator);
    }

    public function show(Request $request, string $resourceKey, int $id): JsonResponse
    {
        $manifest = $this->manifest($resourceKey);
        $this->authorize($request, $manifest, 'view');

        $model = $manifest->model()->newQuery()->findOrFail($id);

        return ApiResponse::ok(['item' => $model->toArray()]);
    }

    public function store(Request $request, string $resourceKey, CreateResource $action): JsonResponse
    {
        $manifest = $this->manifest($resourceKey);
        $this->authorize($request, $manifest, 'create');

        $validator = Validator::make($request->all(), $manifest->rules(forUpdate: false));
        if ($validator->fails()) {
            return ApiResponse::validationError($validator->errors()->toArray());
        }

        $model = $action->handle($manifest, $validator->validated());

        return ApiResponse::ok(['item' => $model->toArray()]);
    }

    public function update(Request $request, string $resourceKey, int $id, UpdateResource $action): JsonResponse
    {
        $manifest = $this->manifest($resourceKey);
        $this->authorize($request, $manifest, 'update');

        $model = $manifest->model()->newQuery()->findOrFail($id);

        $validator = Validator::make($request->all(), $manifest->rules(forUpdate: true));
        if ($validator->fails()) {
            return ApiResponse::validationError($validator->errors()->toArray());
        }

        $model = $action->handle($manifest, $model, $validator->validated());

        return ApiResponse::ok(['item' => $model->toArray()]);
    }

    public function destroy(Request $request, string $resourceKey, int $id, DeleteResource $action): JsonResponse
    {
        $manifest = $this->manifest($resourceKey);
        $this->authorize($request, $manifest, 'delete');

        $model = $manifest->model()->newQuery()->findOrFail($id);
        $deleted = $action->handle($manifest, $model);

        if (! $deleted) {
            throw new DomainException(ErrorCodes::HTTP_ERROR, '刪除失敗', 500);
        }

        return ApiResponse::ok(['status' => 'deleted']);
    }

    private function manifest(string $resourceKey): ResourceManifest
    {
        $manifest = ResourceRegistry::get($resourceKey);
        if (! $manifest) {
            throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, "資源 {$resourceKey} 不存在", 404);
        }

        return $manifest;
    }

    /**
     * FR-CRUD-009: each action maps to <resource>:<action> permission.
     * Gate::before (module-rbac-basic) covers the actual check.
     */
    private function authorize(Request $request, ResourceManifest $manifest, string $action): void
    {
        $user = $request->user();
        if (! $user) {
            throw new DomainException(ErrorCodes::UNAUTHORIZED, '需登入', 401);
        }

        $permission = "{$manifest->resourceKey}:{$action}";
        if (! $user->can($permission)) {
            throw new DomainException(ErrorCodes::FORBIDDEN, "無 {$permission} 權限", 403);
        }
    }
}
