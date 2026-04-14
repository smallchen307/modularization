<?php

namespace Modules\Commerce\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Commerce\Models\Cart;
use Modules\Commerce\Models\Order;
use Modules\Commerce\Models\OrderItem;
use Modules\Commerce\Models\ProductVariant;
use Modules\Commerce\Models\PromoCode;
use Modules\Commerce\Models\PromoCodeUsage;
use Modules\Commerce\Services\ShippingCalculator;

class Checkout
{
    /**
     * @param  array{
     *   recipient_name:string, recipient_phone:string, postal_code?:string,
     *   city?:string, district?:string, address_line:string, note?:string,
     *   promo_code?:string, shipping_fee?:int
     * } $shipping
     */
    public function handle(Cart $cart, array $shipping, ?int $userId): Order
    {
        return DB::transaction(function () use ($cart, $shipping, $userId) {
            $items = $cart->items()->get();
            if ($items->isEmpty()) {
                throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'Cart is empty', 422);
            }

            $subtotal = 0;
            $snapshots = [];
            foreach ($items as $item) {
                // Lock variant row for stock decrement safety.
                $variant = ProductVariant::where('id', $item->variant_id)->lockForUpdate()->first();
                if (! $variant || ! $variant->is_active) {
                    throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, "Variant {$item->variant_id} unavailable", 404);
                }
                if ($variant->stock < $item->qty) {
                    throw new DomainException(ErrorCodes::OUT_OF_STOCK, "Out of stock: {$variant->sku}", 409);
                }
                $lineSubtotal = $variant->price * $item->qty;
                $subtotal += $lineSubtotal;
                $snapshots[] = [
                    'variant' => $variant,
                    'product_id' => $variant->product_id,
                    'qty' => $item->qty,
                    'price' => $variant->price,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $discount = 0;
            $promoCodeId = null;
            if (! empty($shipping['promo_code'])) {
                $promo = PromoCode::where('code', $shipping['promo_code'])->lockForUpdate()->first();
                if (! $promo || ! $promo->isValidNow()) {
                    throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'Invalid promo code', 422);
                }
                if ($userId && $promo->max_uses_per_user !== null) {
                    $userUses = PromoCodeUsage::where('promo_code_id', $promo->id)
                        ->where('user_id', $userId)
                        ->count();
                    if ($userUses >= $promo->max_uses_per_user) {
                        throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'Promo code user limit reached', 422);
                    }
                }
                $discount = $promo->discountFor($subtotal);
                $promoCodeId = $promo->id;
            }

            // Shipping fee is always server-computed; client input is ignored.
            $shippingFee = app(ShippingCalculator::class)->calculate($subtotal);
            $total = max(0, $subtotal - $discount + $shippingFee);

            $order = Order::create([
                'code' => 'ORD'.strtoupper(Str::random(10)),
                'user_id' => $userId,
                'status' => Order::S_PENDING_PAYMENT,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'promo_code_id' => $promoCodeId,
                'recipient_name' => $shipping['recipient_name'] ?? null,
                'recipient_phone' => $shipping['recipient_phone'] ?? null,
                'postal_code' => $shipping['postal_code'] ?? null,
                'city' => $shipping['city'] ?? null,
                'district' => $shipping['district'] ?? null,
                'address_line' => $shipping['address_line'] ?? null,
                'note' => $shipping['note'] ?? null,
            ]);

            foreach ($snapshots as $snap) {
                $variant = $snap['variant'];
                // Decrement with guard to avoid race between SELECT and UPDATE.
                $affected = ProductVariant::where('id', $variant->id)
                    ->where('stock', '>=', $snap['qty'])
                    ->decrement('stock', $snap['qty']);
                if ($affected === 0) {
                    throw new DomainException(ErrorCodes::OUT_OF_STOCK, "Stock race for {$variant->sku}", 409);
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $snap['product_id'],
                    'variant_id' => $variant->id,
                    'product_name' => $variant->product?->name ?? '',
                    'variant_name' => $variant->name,
                    'price' => $snap['price'],
                    'qty' => $snap['qty'],
                    'subtotal' => $snap['subtotal'],
                ]);
            }

            if ($promoCodeId) {
                PromoCode::where('id', $promoCodeId)->increment('used_count');
                PromoCodeUsage::create([
                    'promo_code_id' => $promoCodeId,
                    'user_id' => $userId,
                    'order_id' => $order->id,
                ]);
            }

            $cart->items()->delete();

            EventBus::emit('order.created', [
                'order_id' => $order->id,
                'order_code' => $order->code,
                'user_id' => $userId,
                'total' => $total,
            ]);

            return $order->load('items');
        });
    }
}
