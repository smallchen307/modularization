<?php

namespace Modules\Rbac\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\EventBus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Modules\Rbac\Actions\CreateRole;
use Modules\Rbac\Actions\UpdateRole;
use Modules\Rbac\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $paginator = Role::query()
            ->with('permissions')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::list($paginator);
    }

    public function show(int $id): JsonResponse
    {
        $role = Role::with('permissions')->findOrFail($id);

        return ApiResponse::ok(['role' => $this->toArray($role)]);
    }

    public function store(Request $request, CreateRole $action): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:60', 'unique:roles,slug', 'regex:/^[a-z][a-z0-9_-]*$/'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'regex:/^(\*|[a-z][a-z0-9_]*:[a-z][a-z0-9_]*)$/'],
        ]);

        if ($validator->fails()) {
            return ApiResponse::validationError($validator->errors()->toArray());
        }

        $role = $action->handle($validator->validated());

        return ApiResponse::ok(['role' => $this->toArray($role->load('permissions'))]);
    }

    public function update(Request $request, int $id, UpdateRole $action): JsonResponse
    {
        $role = Role::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'regex:/^(\*|[a-z][a-z0-9_]*:[a-z][a-z0-9_]*)$/'],
        ]);

        if ($validator->fails()) {
            return ApiResponse::validationError($validator->errors()->toArray());
        }

        $role = $action->handle($role, $validator->validated());

        return ApiResponse::ok(['role' => $this->toArray($role->load('permissions'))]);
    }

    public function destroy(int $id): JsonResponse
    {
        $role = Role::findOrFail($id);

        UpdateRole::assertDeletable($role);

        $role->delete();

        EventBus::emit('role.deleted', [
            'role_id' => $id,
            'slug' => $role->slug,
        ]);

        return ApiResponse::ok(['status' => 'deleted']);
    }

    /** FR-RBAC-005 */
    public function permissions(): JsonResponse
    {
        return ApiResponse::ok([
            'permissions' => PermissionCatalogController::list(),
        ]);
    }

    private function toArray(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'slug' => $role->slug,
            'description' => $role->description,
            'is_system' => $role->is_system,
            'permissions' => $role->permissionKeys(),
        ];
    }
}
