<?php

namespace Modules\Invoice\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Modules\Invoice\Models\Invoice;
use Modules\Invoice\Services\InvoiceProvider;

class VoidInvoice
{
    public function __construct(private readonly InvoiceProvider $provider) {}

    public function handle(Invoice $invoice, ?string $reason = null): Invoice
    {
        if ($invoice->status !== Invoice::S_ISSUED) {
            throw new DomainException('invalid_transition', 'Only issued invoices can be voided', 409);
        }

        // FR-INVOICE-012: 7-day void window; beyond that use allowance flow.
        if (! $invoice->isWithinVoidWindow()) {
            throw new DomainException(
                'VOID_WINDOW_EXPIRED',
                '超過 7 天作廢期限，請改走折讓流程',
                409,
            );
        }

        $this->provider->void($invoice, $reason);

        $invoice->update([
            'status' => Invoice::S_VOIDED,
            'voided_at' => now(),
        ]);

        EventBus::emit('invoice.voided', [
            'invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'reason' => $reason,
        ]);

        return $invoice->fresh();
    }
}
