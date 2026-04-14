<?php

namespace Modules\Commerce\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Commerce\Actions\TransitionOrder;
use Modules\Commerce\Models\Order;

class OrderAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);
        $paginator = $qf->apply(Order::query(), [
            'sortable' => ['id', 'created_at', 'total', 'status'],
            'filterable' => ['status', 'user_id'],
            'searchable' => ['code', 'recipient_name'],
        ])->paginate($qf->perPage);

        return ApiResponse::list($paginator);
    }

    public function show(int $id): JsonResponse
    {
        $order = Order::with('items')->findOrFail($id);

        return ApiResponse::ok(['item' => $order->toArray()]);
    }

    public function ship(int $id, TransitionOrder $action): JsonResponse
    {
        $order = Order::findOrFail($id);
        $next = $order->status === Order::S_PAID ? Order::S_PROCESSING : Order::S_SHIPPED;
        if ($order->status === Order::S_PAID) {
            $order = $action->handle($order, Order::S_PROCESSING);
        }
        $order = $action->handle($order, Order::S_SHIPPED);

        return ApiResponse::ok(['item' => $order->toArray()]);
    }

    public function cancel(int $id, TransitionOrder $action): JsonResponse
    {
        $order = Order::findOrFail($id);
        $order = $action->handle($order, Order::S_CANCELLED);

        return ApiResponse::ok(['item' => $order->toArray()]);
    }

    public function refund(int $id, TransitionOrder $action): JsonResponse
    {
        $order = Order::findOrFail($id);
        $order = $action->handle($order, Order::S_REFUNDED);

        return ApiResponse::ok(['item' => $order->toArray()]);
    }
}
