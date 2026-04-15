<?php

namespace Demos\DemoEEcommerce\Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Commerce\Models\Order;
use Modules\Commerce\Models\Product;
use Modules\Commerce\Models\ProductVariant;
use Modules\Invoice\Models\Invoice;
use Tests\TestCase;

/**
 * Demo E (spec Ch.14.5): E-commerce.
 * DoD: 加購物車 → 結帳付款 → 訂單成立 → 自動開立發票。
 */
class DemoEE2ETest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_checkout_payment_auto_invoice_flow(): void
    {
        $product = Product::create(['name' => 'T-shirt', 'slug' => 'tshirt', 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'TSHIRT-L',
            'name' => 'Large',
            'price' => 500,
            'stock' => 10,
            'is_active' => true,
        ]);

        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/cart', ['variant_id' => $variant->id, 'qty' => 2])->assertOk();

        $checkout = $this->postJson('/api/checkout', [
            'recipient_name' => '王大明',
            'recipient_phone' => '0912345678',
            'address_line' => '台北市中正區',
        ])->assertOk()->json();

        $orderCode = $checkout['order_code'];
        $total = $checkout['total'];

        $this->postJson('/api/payments/callback', [
            'provider' => 'ecpay',
            'transaction_id' => 'TX-E2E-1',
            'order_code' => $orderCode,
            'amount' => $total,
            'status' => 'success',
            'signature' => 'ok',
        ], ['X-Idempotency-Key' => 'demo-e-1'])->assertOk();

        $order = Order::where('code', $orderCode)->first();
        $this->assertNotNull($order);
        $this->assertSame(Order::S_PAID, $order->status);

        // Invoice auto-issued via module-invoice order.paid listener
        $invoice = Invoice::where('order_id', $order->id)->first();
        $this->assertNotNull($invoice, 'Invoice should auto-issue on order.paid');
        $this->assertSame(Invoice::S_ISSUED, $invoice->status);
    }
}
