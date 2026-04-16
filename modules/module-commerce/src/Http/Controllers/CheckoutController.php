<?php

namespace Modules\Commerce\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Commerce\Actions\Checkout;
use Modules\Commerce\Models\Cart;

class CheckoutController extends Controller
{
    public function checkout(Request $request, Checkout $action): JsonResponse
    {
        $validated = $request->validate([
            'recipient_name' => 'required|string|max:120',
            'recipient_phone' => 'required|string|max:32',
            'address_line' => 'required|string|max:500',
            'postal_code' => 'nullable|string|max:16',
            'city' => 'nullable|string|max:64',
            'district' => 'nullable|string|max:64',
            'note' => 'nullable|string|max:500',
            'promo_code' => 'nullable|string|max:64',
            'shipping_fee' => 'nullable|integer|min:0',
        ]);

        $uid = $request->user()?->id;
        $sid = $request->hasSession() ? $request->session()->getId() : null;

        // 必須有身分依據（user_id 或 session_id），否則 query 變 unscoped
        // 會撈到任意 cart — security 漏洞。Codex Sprint C #3。
        if ($uid === null && $sid === null) {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'Cart not found', 422);
        }

        $cart = Cart::query()
            ->when($uid, fn ($q) => $q->where('user_id', $uid))
            ->when(! $uid, fn ($q) => $q->whereNull('user_id')->where('session_id', $sid))
            ->first();

        if (! $cart) {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'Cart not found', 422);
        }

        $order = $action->handle($cart, $validated, $uid);

        return ApiResponse::ok([
            'order_id' => $order->id,
            'order_code' => $order->code,
            'total' => $order->total,
            // Placeholder; real integrations redirect to provider-hosted payment page.
            'payment_url' => '/pay/'.$order->code,
        ]);
    }
}
