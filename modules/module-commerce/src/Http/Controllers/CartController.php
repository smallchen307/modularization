<?php

namespace Modules\Commerce\Http\Controllers;

use App\Core\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Commerce\Actions\AddToCart;
use Modules\Commerce\Models\Cart;
use Modules\Commerce\Models\CartItem;

class CartController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $cart = $this->locate($request);
        if (! $cart) {
            return ApiResponse::ok(['items' => [], 'total' => 0]);
        }

        $items = $cart->items()->with('variant.product')->get();
        $total = $items->sum(fn ($i) => ($i->variant?->price ?? 0) * $i->qty);

        return ApiResponse::ok([
            'items' => $items->map(fn ($i) => [
                'id' => $i->id,
                'product_id' => $i->product_id,
                'variant_id' => $i->variant_id,
                'variant_name' => $i->variant?->name ?? '',
                'product_name' => $i->variant?->product?->name ?? '',
                'qty' => $i->qty,
                'price' => $i->variant?->price ?? 0,
                'subtotal' => ($i->variant?->price ?? 0) * $i->qty,
            ])->values()->all(),
            'total' => $total,
        ]);
    }

    public function add(Request $request, AddToCart $action): JsonResponse
    {
        $validated = $request->validate([
            'variant_id' => 'required|integer|min:1',
            'qty' => 'required|integer|min:1',
        ]);

        $cart = $action->handle(
            userId: $request->user()?->id,
            sessionId: $this->sessionId($request),
            variantId: (int) $validated['variant_id'],
            qty: (int) $validated['qty'],
        );

        return ApiResponse::ok(['cart_id' => $cart->id]);
    }

    public function remove(Request $request, int $itemId): JsonResponse
    {
        $cart = $this->locate($request);
        if ($cart) {
            CartItem::where('cart_id', $cart->id)->where('id', $itemId)->delete();
        }

        return ApiResponse::ok(['status' => 'removed']);
    }

    private function sessionId(Request $request): ?string
    {
        if (! $request->hasSession()) {
            return null;
        }
        return $request->session()->getId();
    }

    private function locate(Request $request): ?Cart
    {
        $uid = $request->user()?->id;
        $sid = $this->sessionId($request);

        // Must scope by either authenticated user_id or an actual session_id.
        // Otherwise (e.g. stateless API without auth) the query would become
        // unscoped and return any random cart — security/data-leak hole.
        if ($uid === null && $sid === null) {
            return null;
        }

        return Cart::query()
            ->when($uid, fn ($q) => $q->where('user_id', $uid))
            ->when(! $uid, fn ($q) => $q->whereNull('user_id')->where('session_id', $sid))
            ->first();
    }
}
