<?php

namespace Modules\Invoice\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Invoice\Models\Invoice;
use Modules\Invoice\Services\InvoiceProvider;
use Modules\Invoice\Services\UniformNumberValidator;
use Throwable;

class IssueInvoice
{
    public function __construct(private readonly InvoiceProvider $provider) {}

    /**
     * @param  array{
     *   order_id:int, amount:int, tax?:int,
     *   invoice_type:string, carrier_type?:?string, carrier_id?:?string,
     *   tax_id?:?string, company_name?:?string, donate_code?:?string,
     *   provider?:string
     * } $input
     */
    public function handle(array $input): Invoice
    {
        if (! empty($input['tax_id']) && ! UniformNumberValidator::isValid($input['tax_id'])) {
            throw new DomainException(ErrorCodes::UNIFORM_NUMBER_INVALID, "統編 {$input['tax_id']} 格式錯誤", 422);
        }

        // Any invoice row for this order (any status, including terminal)
        // blocks a new issue. Terminal states are not retriable via issue.
        $existing = Invoice::where('order_id', $input['order_id'])->first();
        if ($existing) {
            throw new DomainException(ErrorCodes::INVOICE_ALREADY_ISSUED, 'Invoice already exists for order', 409);
        }

        // Company invoice must carry a uniform number.
        if (($input['invoice_type'] ?? null) === 'company' && empty($input['tax_id'])) {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'company invoice requires tax_id', 422);
        }

        $invoice = DB::transaction(function () use ($input) {
            return Invoice::create([
                'order_id' => $input['order_id'],
                'status' => Invoice::S_PENDING,
                'provider' => $input['provider'] ?? 'ecpay',
                'invoice_type' => $input['invoice_type'],
                'carrier_type' => $input['carrier_type'] ?? null,
                'carrier_id' => $input['carrier_id'] ?? null,
                'tax_id' => $input['tax_id'] ?? null,
                'company_name' => $input['company_name'] ?? null,
                'donate_code' => $input['donate_code'] ?? null,
                'amount' => (int) $input['amount'],
                'tax' => (int) ($input['tax'] ?? 0),
            ]);
        });

        return $this->attemptIssue($invoice);
    }

    /**
     * Provider call isolated from DB transaction so a remote failure does
     * not poison the pending_issue row — the retry path can pick it up.
     */
    public function attemptIssue(Invoice $invoice): Invoice
    {
        try {
            $invoice->increment('issue_attempts');
            $result = $this->provider->issue($invoice);

            $invoice->update([
                'invoice_number' => $result['invoice_number'],
                'provider_invoice_id' => $result['provider_invoice_id'],
                'raw_response' => $result['raw_response'],
                'status' => Invoice::S_ISSUED,
                'issued_at' => now(),
            ]);

            EventBus::emit('invoice.issued', [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'order_id' => $invoice->order_id,
            ]);
        } catch (Throwable $e) {
            Log::warning('[invoice] provider issue failed', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);
            EventBus::emit('invoice.issue_failed', [
                'invoice_id' => $invoice->id,
                'order_id' => $invoice->order_id,
                'attempts' => $invoice->issue_attempts,
            ]);
            throw new DomainException(ErrorCodes::INVOICE_ISSUE_FAILED, 'Issue failed', 500);
        }

        return $invoice->fresh();
    }
}
