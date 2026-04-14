<?php

namespace Modules\Dashboard\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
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
                'value' => $this->invokeCallback($card['value'], "card {$card['key']}"),
                'group' => $card['group'],
                'format' => $card['format'],
            ];
        }

        return ApiResponse::ok(['items' => $cards]);
    }

    public function chart(Request $request, string $chartKey): JsonResponse
    {
        $chart = DashboardRegistry::chart($chartKey);

        // Chart enumeration mitigation: if the caller cannot see the chart
        // (either because it does not exist or because they lack its
        // permission), always respond with the same 404 shape so low-
        // privilege users cannot enumerate chart keys.
        if (! $chart || ! $this->userCan($request->user(), $chart['permission'])) {
            throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, "Chart {$chartKey} not found", 404);
        }

        return ApiResponse::ok([
            'key' => $chart['key'],
            'label' => $chart['label'],
            'type' => $chart['type'],
            'data' => $this->invokeCallback($chart['data'], "chart {$chart['key']}"),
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

    /**
     * Callback execution must never leak exception details to the API.
     * Log the original throwable, but surface a generic 500 so downstream
     * modules cannot crash the dashboard contract.
     */
    private function invokeCallback(callable $cb, string $context): mixed
    {
        try {
            return $cb();
        } catch (\Throwable $e) {
            Log::warning('[dashboard] callback failed', [
                'context' => $context,
                'error' => $e->getMessage(),
            ]);
            throw new DomainException(
                ErrorCodes::HTTP_ERROR,
                "Dashboard {$context} failed to compute",
                500
            );
        }
    }
}
