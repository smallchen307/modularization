<?php

namespace Modules\Commerce\Actions;

use App\Core\DomainException;
use App\Core\EventBus;
use Modules\Commerce\Models\Order;

/**
 * Enforces Ch.23.1 order state machine.
 */
class TransitionOrder
{
    /**
     * Legal transitions per Ch.23.1. pending_payment -> paid is intentionally
     * absent here: only HandlePaymentCallback may perform that transition
     * (after signature + amount checks), keeping order.paid single-sourced.
     */
    private const ALLOWED = [
        Order::S_DRAFT => [Order::S_PENDING_PAYMENT],
        Order::S_PENDING_PAYMENT => [Order::S_CANCELLED],
        Order::S_PAID => [Order::S_PROCESSING, Order::S_REFUNDED, Order::S_CANCELLED],
        Order::S_PROCESSING => [Order::S_SHIPPED, Order::S_REFUNDED],
        Order::S_SHIPPED => [Order::S_COMPLETED, Order::S_REFUNDED],
        Order::S_COMPLETED => [Order::S_REFUNDED],
    ];

    public function handle(Order $order, string $to): Order
    {
        $from = $order->status;
        $legal = self::ALLOWED[$from] ?? [];
        if (! in_array($to, $legal, true)) {
            throw new DomainException('invalid_transition', "Order {$from} -> {$to} not allowed", 409);
        }

        $updates = ['status' => $to];
        match ($to) {
            Order::S_SHIPPED => $updates['shipped_at'] = now(),
            Order::S_COMPLETED => $updates['completed_at'] = now(),
            Order::S_CANCELLED => $updates['cancelled_at'] = now(),
            default => null,
        };

        $order->update($updates);

        // order.paid is never emitted from this generic transition action —
        // HandlePaymentCallback is the single authoritative emitter.
        $eventName = match ($to) {
            Order::S_SHIPPED => 'order.shipped',
            Order::S_COMPLETED => 'order.completed',
            Order::S_CANCELLED => 'order.cancelled',
            Order::S_REFUNDED => 'order.refunded',
            default => null,
        };
        if ($eventName) {
            EventBus::emit($eventName, ['order_id' => $order->id, 'order_code' => $order->code]);
        }

        return $order->fresh();
    }
}
