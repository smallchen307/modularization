<?php

namespace Modules\Commerce\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\Commerce\Actions\HandlePaymentCallback;

class PaymentWebhookController extends Controller
{
    public function callback(Request $request, HandlePaymentCallback $action): JsonResponse
    {
        $validated = $request->validate([
            'provider' => 'required|string|in:ecpay,newebpay,linepay',
            'transaction_id' => 'required|string|max:128',
            'order_code' => 'required|string|max:32',
            'amount' => 'required|integer|min:0',
            'status' => 'required|string|in:success,failed',
            'signature' => 'nullable|string',
        ]);

        $idempotencyKey = $request->header('X-Idempotency-Key')
            ?: $validated['provider'].':'.$validated['transaction_id'];

        if (preg_match('/[\r\n]/', $idempotencyKey)) {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'Invalid idempotency key', 422);
        }

        $result = $action->handle(array_merge($validated, ['raw' => $request->all()]), $idempotencyKey);

        return ApiResponse::ok($result);
    }
}
