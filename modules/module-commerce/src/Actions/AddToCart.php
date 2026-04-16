<?php

namespace Modules\Commerce\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Support\Facades\DB;
use Modules\Commerce\Models\Cart;
use Modules\Commerce\Models\CartItem;
use Modules\Commerce\Models\ProductVariant;

class AddToCart
{
    public function handle(?int $userId, ?string $sessionId, int $variantId, int $qty): Cart
    {
        if ($qty < 1) {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'qty must be >= 1', 422);
        }

        return DB::transaction(function () use ($userId, $sessionId, $variantId, $qty) {
            /** @var ProductVariant $variant */
            $variant = ProductVariant::where('is_active', true)->find($variantId);
            if (! $variant) {
                throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, "Variant {$variantId} not available", 404);
            }

            if ($variant->stock < $qty) {
                throw new DomainException(ErrorCodes::OUT_OF_STOCK, "Insufficient stock for variant {$variantId}", 409);
            }

            // 必須有身分依據（user_id 或 session_id），否則 query 會變
            // unscoped → 借用別人 cart。Codex Sprint C security fix.
            if ($userId === null && $sessionId === null) {
                throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'No user or session context for cart', 400);
            }

            $cart = Cart::query()
                ->when($userId, fn ($q, $uid) => $q->where('user_id', $uid))
                ->when(! $userId, fn ($q) => $q->whereNull('user_id')->where('session_id', $sessionId))
                ->first();

            if (! $cart) {
                $cart = Cart::create(['user_id' => $userId, 'session_id' => $sessionId]);
            }

            $existing = $cart->items()->where('variant_id', $variantId)->first();
            if ($existing) {
                $newQty = $existing->qty + $qty;
                if ($variant->stock < $newQty) {
                    throw new DomainException(ErrorCodes::INSUFFICIENT_STOCK, 'Combined qty exceeds stock', 409);
                }
                $existing->update(['qty' => $newQty]);
            } else {
                CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $variant->product_id,
                    'variant_id' => $variant->id,
                    'qty' => $qty,
                ]);
            }

            return $cart->load('items');
        });
    }
}
