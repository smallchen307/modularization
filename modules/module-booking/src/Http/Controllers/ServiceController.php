<?php

namespace Modules\Booking\Http\Controllers;

use App\Core\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Booking\Models\Service;

class ServiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = Service::where('is_active', true)->orderBy('sort')->orderBy('id')->get();

        return ApiResponse::list($items->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'slug' => $s->slug,
            'duration' => $s->duration_minutes,
            'price' => $s->price,
            'max_capacity' => $s->max_capacity,
        ])->values()->all());
    }
}
