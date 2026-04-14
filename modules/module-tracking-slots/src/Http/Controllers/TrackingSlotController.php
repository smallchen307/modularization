<?php

namespace Modules\Tracking\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Tracking\Actions\DeleteTrackingSlot;
use Modules\Tracking\Actions\UpsertTrackingSlot;
use Modules\Tracking\Http\Requests\TrackingSlotRequest;
use Modules\Tracking\Models\TrackingSlot;

class TrackingSlotController extends Controller
{
    /**
     * GET /api/tracking-slots
     * Public — returns only active slots ordered by sort asc, id asc.
     */
    public function publicList(): JsonResponse
    {
        $slots = TrackingSlot::active()->get();

        return ApiResponse::ok($slots->map(fn ($s) => $this->format($s))->values()->all());
    }

    /**
     * GET /admin/tracking-slots
     * Requires auth:sanctum + can:tracking:manage. Returns all slots.
     */
    public function adminList(): JsonResponse
    {
        $slots = TrackingSlot::orderBy('sort')->orderBy('id')->get();

        return ApiResponse::ok($slots->map(fn ($s) => $this->format($s))->values()->all());
    }

    /**
     * GET /admin/tracking-slots/{id}
     * Requires auth:sanctum + can:tracking:manage.
     */
    public function show(int $id): JsonResponse
    {
        $slot = TrackingSlot::find($id);

        if ($slot === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "Tracking slot #{$id} not found.",
                404
            );
        }

        return ApiResponse::ok($this->format($slot));
    }

    /**
     * POST /admin/tracking-slots
     * Requires auth:sanctum + can:tracking:manage.
     */
    public function store(TrackingSlotRequest $request): JsonResponse
    {
        $action = new UpsertTrackingSlot;
        $slot   = $action->handle(null, $request->validated());

        return ApiResponse::ok($this->format($slot));
    }

    /**
     * PUT /admin/tracking-slots/{id}
     * Requires auth:sanctum + can:tracking:manage.
     */
    public function update(TrackingSlotRequest $request, int $id): JsonResponse
    {
        $action = new UpsertTrackingSlot;
        $slot   = $action->handle($id, $request->validated());

        return ApiResponse::ok($this->format($slot));
    }

    /**
     * DELETE /admin/tracking-slots/{id}
     * Requires auth:sanctum + can:tracking:manage.
     */
    public function destroy(int $id): JsonResponse
    {
        $action = new DeleteTrackingSlot;
        $action->handle($id);

        return ApiResponse::ok(['deleted' => true]);
    }

    private function format(TrackingSlot $slot): array
    {
        return [
            'id'        => $slot->id,
            'name'      => $slot->name,
            'slot'      => $slot->slot,
            'is_active' => $slot->is_active,
            'sort'      => $slot->sort,
        ];
    }
}
