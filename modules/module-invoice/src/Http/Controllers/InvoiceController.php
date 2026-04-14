<?php

namespace Modules\Invoice\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Invoice\Actions\CreateAllowance;
use Modules\Invoice\Actions\VoidInvoice;
use Modules\Invoice\Models\Invoice;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);
        $paginator = $qf->apply(Invoice::query(), [
            'sortable' => ['id', 'created_at', 'issued_at', 'status'],
            'filterable' => ['status', 'provider', 'invoice_type', 'order_id'],
            'searchable' => ['invoice_number', 'tax_id'],
        ])->paginate($qf->perPage);

        return ApiResponse::list($paginator);
    }

    public function show(int $id): JsonResponse
    {
        $invoice = Invoice::with('allowances')->findOrFail($id);

        return ApiResponse::ok(['item' => $invoice->toArray()]);
    }

    public function void(Request $request, int $id, VoidInvoice $action): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);
        $invoice = $action->handle($invoice, $request->input('reason'));

        return ApiResponse::ok(['item' => $invoice->toArray()]);
    }

    public function allowance(Request $request, int $id, CreateAllowance $action): JsonResponse
    {
        $validated = $request->validate([
            'amount' => 'required|integer|min:1',
            'reason' => 'nullable|string|max:500',
        ]);

        $invoice = Invoice::findOrFail($id);
        $allowance = $action->handle($invoice, (int) $validated['amount'], $validated['reason'] ?? null);

        return ApiResponse::ok(['item' => $allowance->toArray()]);
    }
}
