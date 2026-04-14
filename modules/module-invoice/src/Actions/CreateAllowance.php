<?php

namespace Modules\Invoice\Actions;

use App\Core\DomainException;
use App\Core\EventBus;
use Illuminate\Support\Facades\DB;
use Modules\Invoice\Models\Invoice;
use Modules\Invoice\Models\InvoiceAllowance;
use Modules\Invoice\Services\InvoiceProvider;

class CreateAllowance
{
    public function __construct(private readonly InvoiceProvider $provider) {}

    public function handle(Invoice $invoice, int $amount, ?string $reason = null): InvoiceAllowance
    {
        // Ch.23.3: only 'issued' -> 'allowance_created' is legal. Terminal
        // states (voided / allowance_created) and pending are rejected.
        if ($invoice->status !== Invoice::S_ISSUED) {
            throw new DomainException(
                'invalid_transition',
                "Allowance requires issued invoice; got {$invoice->status}",
                409,
            );
        }
        if ($amount <= 0 || $amount > $invoice->amount) {
            throw new DomainException('VALIDATION_FAILED', 'Allowance amount out of range', 422);
        }

        return DB::transaction(function () use ($invoice, $amount, $reason) {
            $result = $this->provider->allowance($invoice, $amount, $reason);

            $allowance = InvoiceAllowance::create([
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'reason' => $reason,
                'provider_allowance_id' => $result['provider_allowance_id'],
                'raw_response' => $result['raw_response'],
            ]);

            $invoice->update(['status' => Invoice::S_ALLOWANCE]);

            EventBus::emit('invoice.allowance_created', [
                'invoice_id' => $invoice->id,
                'allowance_id' => $allowance->id,
                'amount' => $amount,
            ]);

            return $allowance;
        });
    }
}
