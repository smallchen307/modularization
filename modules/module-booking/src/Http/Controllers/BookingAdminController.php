<?php

namespace Modules\Booking\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Booking\Actions\TransitionBooking;
use Modules\Booking\Models\Booking;

class BookingAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);
        $paginator = $qf->apply(Booking::query(), [
            'sortable' => ['id', 'slot_start', 'status', 'created_at'],
            'filterable' => ['status', 'provider_id', 'service_id', 'user_id'],
            'searchable' => ['code', 'contact_name', 'contact_phone'],
        ])->paginate($qf->perPage);

        return ApiResponse::list($paginator);
    }

    public function confirm(int $id, TransitionBooking $action): JsonResponse
    {
        $booking = Booking::findOrFail($id);
        $booking = $action->handle($booking, Booking::S_CONFIRMED);

        return ApiResponse::ok(['item' => $booking->toArray()]);
    }

    public function complete(int $id, TransitionBooking $action): JsonResponse
    {
        $booking = Booking::findOrFail($id);
        $booking = $action->handle($booking, Booking::S_COMPLETED);

        return ApiResponse::ok(['item' => $booking->toArray()]);
    }

    public function checkIn(int $id, TransitionBooking $action): JsonResponse
    {
        $booking = Booking::findOrFail($id);
        $booking = $action->handle($booking, Booking::S_CHECKED_IN);

        return ApiResponse::ok(['item' => $booking->toArray()]);
    }

    public function noShow(int $id, TransitionBooking $action): JsonResponse
    {
        $booking = Booking::findOrFail($id);
        $booking = $action->handle($booking, Booking::S_NO_SHOW);

        return ApiResponse::ok(['item' => $booking->toArray()]);
    }
}
