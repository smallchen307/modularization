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
    /** Public — frontend reads active slots for injection; code is needed here. */
    public function publicList(): JsonResponse
    {
        $slots = TrackingSlot::active()->get();

        return ApiResponse::list($slots->map(fn ($s) => $this->formatPublic($s))->values()->all());
    }

    public function adminList(): JsonResponse
    {
        $slots = TrackingSlot::orderBy('sort')->orderBy('id')->get();

        return ApiResponse::list($slots->map(fn ($s) => $this->formatAdmin($s))->values()->all());
    }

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

        return ApiResponse::ok(['item' => $this->formatAdmin($slot)]);
    }

    public function store(TrackingSlotRequest $request): JsonResponse
    {
        $slot = (new UpsertTrackingSlot)->handle(null, $request->validated());

        return ApiResponse::ok(['item' => $this->formatAdmin($slot)]);
    }

    public function update(TrackingSlotRequest $request, int $id): JsonResponse
    {
        $slot = (new UpsertTrackingSlot)->handle($id, $request->validated());

        return ApiResponse::ok(['item' => $this->formatAdmin($slot)]);
    }

    public function destroy(int $id): JsonResponse
    {
        (new DeleteTrackingSlot)->handle($id);

        return ApiResponse::ok(['deleted' => true]);
    }

    /** Public payload: frontend needs the script body; trusted admin-authored content. */
    private function formatPublic(TrackingSlot $slot): array
    {
        return [
            'id' => $slot->id,
            'name' => $slot->name,
            'slot' => $slot->slot,
            'code' => $slot->code,
            'sort' => $slot->sort,
        ];
    }

    /** Admin payload: includes code so the edit form can populate it. */
    private function formatAdmin(TrackingSlot $slot): array
    {
        return [
            'id' => $slot->id,
            'name' => $slot->name,
            'slot' => $slot->slot,
            'code' => $slot->code,
            'is_active' => $slot->is_active,
            'sort' => $slot->sort,
        ];
    }
}
