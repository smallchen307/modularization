<?php

namespace Modules\Booking\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Booking\Actions\CancelBooking;
use Modules\Booking\Actions\CreateBooking;
use Modules\Booking\Models\Booking;

class BookingController extends Controller
{
    public function create(Request $request, CreateBooking $action): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => 'required|integer',
            'provider_id' => 'nullable|integer',
            'slot_start' => 'required|date',
            'contact_name' => 'required|string|max:120',
            'contact_phone' => 'required|string|max:32',
            'contact_email' => 'nullable|email|max:180',
            'note' => 'nullable|string|max:500',
        ]);

        $booking = $action->handle($validated, $request->user()?->id);

        return ApiResponse::ok([
            'booking_id' => $booking->id,
            'booking_code' => $booking->code,
            'status' => $booking->status,
        ]);
    }

    public function cancel(Request $request, int $id, CancelBooking $action): JsonResponse
    {
        $booking = Booking::findOrFail($id);
        $user = $request->user();

        // Own booking (member cancels within policy) OR admin (bookings:cancel).
        $isOwner = $user && $booking->user_id === $user->id;
        $isAdmin = $user && method_exists($user, 'hasPermission') && $user->hasPermission('bookings:cancel');
        if (! $isOwner && ! $isAdmin) {
            throw new DomainException(ErrorCodes::FORBIDDEN, 'Cannot cancel this booking', 403);
        }

        $booking = $action->handle($booking, $request->input('reason'), $isAdmin && ! $isOwner);

        return ApiResponse::ok(['item' => $booking->toArray()]);
    }
}
