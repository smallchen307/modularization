<?php

namespace Modules\Booking\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Booking\Models\Provider;
use Modules\Booking\Models\Service;
use Modules\Booking\Services\AvailabilityCalculator;

class AvailabilityController extends Controller
{
    public function index(Request $request, AvailabilityCalculator $calc): JsonResponse
    {
        $request->validate([
            'service_id' => 'required|integer',
            'provider_id' => 'nullable|integer',
            'date' => 'required|date',
        ]);

        $service = Service::find($request->integer('service_id'));
        if (! $service) {
            throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, 'Service not found', 404);
        }

        $provider = null;
        if ($request->filled('provider_id')) {
            $provider = Provider::find($request->integer('provider_id'));
        }

        $date = Carbon::parse($request->input('date'));

        return ApiResponse::ok(['slots' => $calc->slotsFor($service, $provider, $date)]);
    }
}
