<?php

namespace Modules\Dashboard\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Dashboard\DashboardRegistry;

class DashboardController extends Controller
{
    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();

        $cards = [];
        foreach (DashboardRegistry::cards() as $card) {
            if (! $this->userCan($user, $card['permission'])) {
                continue;
            }

            $cards[] = [
                'key' => $card['key'],
                'label' => $card['label'],
                'value' => ($card['value'])(),
                'group' => $card['group'],
                'format' => $card['format'],
            ];
        }

        return ApiResponse::ok(['items' => $cards]);
    }

    public function chart(Request $request, string $chartKey): JsonResponse
    {
        $chart = DashboardRegistry::chart($chartKey);
        if (! $chart) {
            throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, "Chart {$chartKey} not found", 404);
        }

        if (! $this->userCan($request->user(), $chart['permission'])) {
            throw new DomainException(ErrorCodes::FORBIDDEN, '無權檢視此圖表', 403);
        }

        return ApiResponse::ok([
            'key' => $chart['key'],
            'label' => $chart['label'],
            'type' => $chart['type'],
            'data' => ($chart['data'])(),
        ]);
    }

    private function userCan(mixed $user, ?string $permission): bool
    {
        if ($permission === null) {
            return $user !== null;
        }

        if (! $user) {
            return false;
        }

        return (bool) $user->can($permission);
    }
}
