<?php

namespace Modules\Auth\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Auth\Actions\AnonymizeUser;
use Modules\Auth\Actions\ExportPersonalData;
use Modules\Auth\Http\Requests\PersonalDataRequest;

/**
 * FR-AUTH-013/014: personal data export + anonymize. Both require password
 * re-verification; the owner only (or admin with users:delete / users:export)
 * may invoke.
 */
class PersonalDataController extends Controller
{
    public function export(PersonalDataRequest $request, int $id, ExportPersonalData $action): JsonResponse
    {
        $user = $this->resolveSubject($request, $id);
        $data = $action->handle($user, $request->string('password_confirmation'));

        return ApiResponse::ok($data);
    }

    public function destroy(PersonalDataRequest $request, int $id, AnonymizeUser $action): JsonResponse
    {
        $user = $this->resolveSubject($request, $id);
        $action->handle($user, $request->string('password_confirmation'));

        return ApiResponse::ok(['status' => 'anonymized']);
    }

    private function resolveSubject(Request $request, int $id): User
    {
        /** @var User|null $actor */
        $actor = $request->user();
        if (! $actor) {
            throw new DomainException(ErrorCodes::UNAUTHORIZED, '需登入', 401);
        }

        $target = User::whereNull('anonymized_at')->findOrFail($id);

        if ($actor->id !== $target->id) {
            // Admin path requires users:delete or users:export permission (module-rbac will
            // enforce once installed; for now only allow self-service).
            throw new DomainException(ErrorCodes::FORBIDDEN, '僅本人可操作個資', 403);
        }

        return $target;
    }
}
