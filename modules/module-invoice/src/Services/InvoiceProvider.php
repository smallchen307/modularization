<?php

namespace Modules\Invoice\Services;

use Modules\Invoice\Models\Invoice;

/**
 * Provider adapter stub for MIG 4.0 integrations (綠界 / 藍新 / ezPay).
 * Stage 24 ships a fake that returns a deterministic invoice_number so
 * downstream flow is testable without hitting real provider sandboxes.
 * Real handlers plug in during Stage 31 (Demo E).
 */
class InvoiceProvider
{
    public function issue(Invoice $invoice): array
    {
        // Simulate MOF-style invoice number (2 letters + 8 digits).
        $number = 'AB'.str_pad((string) $invoice->id, 8, '0', STR_PAD_LEFT);

        return [
            'invoice_number' => $number,
            'provider_invoice_id' => 'prov_'.$invoice->id,
            'raw_response' => ['ok' => true, 'invoice_number' => $number],
        ];
    }

    public function void(Invoice $invoice, ?string $reason = null): array
    {
        return [
            'status' => 'voided',
            'raw_response' => ['ok' => true, 'reason' => $reason],
        ];
    }

    public function allowance(Invoice $invoice, int $amount, ?string $reason = null): array
    {
        return [
            'provider_allowance_id' => 'alw_'.$invoice->id.'_'.time(),
            'raw_response' => ['ok' => true, 'amount' => $amount, 'reason' => $reason],
        ];
    }
}
