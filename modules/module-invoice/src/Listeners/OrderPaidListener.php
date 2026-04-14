<?php

namespace Modules\Invoice\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;
use Modules\Commerce\Models\Order;
use Modules\Invoice\Actions\IssueInvoice;
use Modules\Invoice\Models\Invoice;

/**
 * FR-INVOICE-005: auto-issue on order.paid. Provider failures are logged
 * and surface via invoice.issue_failed; listener exceptions are swallowed
 * so commerce's event chain is never broken by the invoicing layer.
 */
class OrderPaidListener
{
    public function __construct(private readonly IssueInvoice $action) {}

    public function __invoke(EventEnvelope $envelope): void
    {
        $orderId = $envelope->payload['order_id'] ?? null;
        if (! $orderId) {
            return;
        }

        $order = Order::find($orderId);
        if (! $order) {
            return;
        }

        // Any existing invoice for this order (including terminal voided /
        // allowance_created) means we've already processed this order.paid.
        // Replayed events must be a no-op.
        if (Invoice::where('order_id', $order->id)->exists()) {
            return;
        }

        try {
            $this->action->handle([
                'order_id' => $order->id,
                'amount' => $order->total,
                'tax' => 0,
                'invoice_type' => 'personal',
                'carrier_type' => 'none',
            ]);
        } catch (\Throwable $e) {
            Log::warning('[invoice] auto-issue failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
