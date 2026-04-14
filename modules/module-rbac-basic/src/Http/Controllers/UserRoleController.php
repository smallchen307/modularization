<?php

namespace Modules\Rbac\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Modules\Rbac\Actions\AssignRole;
use Modules\Rbac\Actions\RevokeRole;
use Modules\Rbac\Models\Role;

class UserRoleController extends Controller
{
    public function assign(Request $request, int $id, AssignRole $action): JsonResponse
    {
        $user = User::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'role_id' => ['required_without:role_slug', 'integer'],
            'role_slug' => ['required_without:role_id', 'string'],
        ]);

        if ($validator->fails()) {
            return ApiResponse::validationError($validator->errors()->toArray());
        }

        $role = $this->resolveRole($request);
        $action->handle($user, $role);

        return ApiResponse::ok([
            'user_id' => $user->id,
            'roles' => $user->roles()->pluck('slug')->all(),
        ]);
    }

    public function revoke(int $id, int $roleId, RevokeRole $action): JsonResponse
    {
        $user = User::findOrFail($id);
        $role = Role::findOrFail($roleId);

        $action->handle($user, $role);

        return ApiResponse::ok([
            'user_id' => $user->id,
            'roles' => $user->roles()->pluck('slug')->all(),
        ]);
    }

    private function resolveRole(Request $request): Role
    {
        $role = null;
        if ($request->filled('role_id')) {
            $role = Role::find($request->integer('role_id'));
        } elseif ($request->filled('role_slug')) {
            $role = Role::where('slug', $request->string('role_slug'))->first();
        }

        if (! $role) {
            throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, '角色不存在', 404);
        }

        return $role;
    }
}
