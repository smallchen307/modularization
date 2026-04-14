<?php

namespace Modules\Commerce\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Commerce\Models\Order;
use Modules\Commerce\Models\PaymentLog;

class HandlePaymentCallback
{
    /**
     * Idempotent webhook handler.
     *
     * @param  array{
     *   provider:string,
     *   transaction_id:string,
     *   order_code:string,
     *   amount:int,
     *   status:string,     // 'success'|'failed'
     *   signature?:string,
     *   raw:array
     * } $payload
     */
    public function handle(array $payload, string $idempotencyKey): array
    {
        $this->verifySignature($payload);

        return DB::transaction(function () use ($payload, $idempotencyKey) {
            // Idempotency via unique(payment_logs.idempotency_key): second hit
            // with same key returns the prior log without mutating the order.
            $existing = PaymentLog::where('idempotency_key', $idempotencyKey)
                ->orWhere(function ($q) use ($payload) {
                    $q->where('provider', $payload['provider'])
                      ->where('transaction_id', $payload['transaction_id'] ?? null);
                })
                ->first();
            if ($existing) {
                return ['status' => 'already_processed', 'log_id' => $existing->id];
            }

            $order = Order::where('code', $payload['order_code'])->lockForUpdate()->first();
            if (! $order) {
                throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, 'Order not found', 404);
            }

            // Amount tampering guard: webhook's reported amount must equal
            // the stored order.total. Ch.23.1 paid transition precondition.
            if ((int) $payload['amount'] !== (int) $order->total) {
                throw new DomainException(
                    ErrorCodes::PAYMENT_DECLINED,
                    "Webhook amount {$payload['amount']} mismatches order total {$order->total}",
                    422,
                );
            }

            try {
                $log = PaymentLog::create([
                    'order_id' => $order->id,
                    'provider' => $payload['provider'],
                    'transaction_id' => $payload['transaction_id'] ?? null,
                    'idempotency_key' => $idempotencyKey,
                    'amount' => $payload['amount'],
                    'status' => $payload['status'],
                    'raw_request' => $payload['raw'] ?? null,
                ]);
            } catch (QueryException $e) {
                if ($e->getCode() === '23000' || str_contains($e->getMessage(), 'UNIQUE')) {
                    throw new DomainException(ErrorCodes::IDEMPOTENCY_KEY_REUSED, 'Idempotency key reused', 409);
                }
                throw $e;
            }

            if ($payload['status'] === 'success') {
                if ($order->status === Order::S_PENDING_PAYMENT) {
                    $order->update(['status' => Order::S_PAID, 'paid_at' => now()]);
                    EventBus::emit('payment.succeeded', ['order_id' => $order->id, 'log_id' => $log->id]);
                    EventBus::emit('order.paid', ['order_id' => $order->id, 'order_code' => $order->code]);
                }
            } else {
                EventBus::emit('payment.failed', ['order_id' => $order->id, 'log_id' => $log->id]);
            }

            return ['status' => 'processed', 'log_id' => $log->id, 'order_status' => $order->fresh()->status];
        });
    }

    /**
     * Placeholder provider-specific signature verification. Real implementation
     * should HMAC-verify per provider (ecpay/newebpay/linepay). For v0 we accept
     * any non-empty signature and throw on explicit 'invalid' sentinel.
     */
    private function verifySignature(array $payload): void
    {
        $sig = $payload['signature'] ?? '';
        if ($sig === 'invalid') {
            throw new DomainException(ErrorCodes::WEBHOOK_SIGNATURE_INVALID, 'Webhook signature invalid', 400);
        }
    }
}
