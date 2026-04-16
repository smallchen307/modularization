<?php

namespace Modules\Commerce\Tests\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Commerce\Actions\AddToCart;
use Modules\Commerce\Actions\Checkout;
use Modules\Commerce\Actions\HandlePaymentCallback;
use Modules\Commerce\Actions\TransitionOrder;
use Modules\Commerce\Models\Cart;
use Modules\Commerce\Models\Order;
use Modules\Commerce\Models\PaymentLog;
use Modules\Commerce\Models\Product;
use Modules\Commerce\Models\ProductVariant;
use Modules\Commerce\Models\PromoCode;
use Modules\Commerce\Module;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

class CommerceModuleTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::create(['name' => 'Tee', 'slug' => 'tee-1', 'is_active' => true]);
        $this->variant = ProductVariant::create([
            'product_id' => $this->product->id,
            'sku' => 'TEE-BLK-L',
            'name' => 'Black/L',
            'price' => 500,
            'stock' => 5,
            'is_active' => true,
        ]);
    }

    public function test_module_manifest(): void
    {
        $m = new Module;
        $this->assertSame('module-commerce', $m->code());
        $this->assertContains('order.paid', $m->emits());
        $this->assertContains('payment.succeeded', $m->emits());
    }

    public function test_add_to_cart_creates_cart_and_item(): void
    {
        $user = User::factory()->create();
        $cart = (new AddToCart)->handle($user->id, null, $this->variant->id, 2);
        $this->assertSame(1, $cart->items()->count());
    }

    public function test_add_to_cart_rejects_out_of_stock(): void
    {
        $user = User::factory()->create();
        $this->expectExceptionMessage('Insufficient stock');
        (new AddToCart)->handle($user->id, null, $this->variant->id, 10);
    }

    public function test_checkout_creates_order_and_decrements_stock(): void
    {
        Event::fake();
        $user = User::factory()->create();
        $cart = (new AddToCart)->handle($user->id, null, $this->variant->id, 2);

        $order = (new Checkout)->handle($cart, [
            'recipient_name' => 'Alice',
            'recipient_phone' => '0912345678',
            'address_line' => '台北市',
        ], $user->id);

        $this->assertSame(Order::S_PENDING_PAYMENT, $order->status);
        // Subtotal 1000 >= free shipping threshold 1000 -> shipping_fee 0
        $this->assertSame(500 * 2, $order->total);
        $this->assertSame(3, $this->variant->fresh()->stock);
        Event::assertDispatched('order.created');
    }

    public function test_checkout_applies_promo_code(): void
    {
        $user = User::factory()->create();
        PromoCode::create([
            'code' => 'SAVE10', 'type' => 'percent', 'value' => 10,
            'min_order_amount' => 0, 'is_active' => true,
        ]);
        $cart = (new AddToCart)->handle($user->id, null, $this->variant->id, 2);

        $order = (new Checkout)->handle($cart, [
            'recipient_name' => 'A', 'recipient_phone' => '09',
            'address_line' => 'x', 'promo_code' => 'SAVE10',
        ], $user->id);

        $this->assertSame(100, $order->discount);
        $this->assertSame(900, $order->total);
    }

    public function test_concurrent_checkout_prevents_oversell(): void
    {
        $user = User::factory()->create();
        $cart = (new AddToCart)->handle($user->id, null, $this->variant->id, 5);
        (new Checkout)->handle($cart, [
            'recipient_name' => 'A', 'recipient_phone' => '09', 'address_line' => 'x',
        ], $user->id);
        $this->assertSame(0, $this->variant->fresh()->stock);

        // Second checkout attempt with a new cart (but variant now empty)
        $user2 = User::factory()->create();
        $cart2 = Cart::create(['user_id' => $user2->id]);
        $cart2->items()->create([
            'product_id' => $this->product->id,
            'variant_id' => $this->variant->id,
            'qty' => 1,
        ]);
        $this->expectExceptionMessage('Out of stock');
        (new Checkout)->handle($cart2, [
            'recipient_name' => 'B', 'recipient_phone' => '09', 'address_line' => 'y',
        ], $user2->id);
    }

    public function test_payment_webhook_marks_order_paid_and_is_idempotent(): void
    {
        Event::fake();
        $user = User::factory()->create();
        $cart = (new AddToCart)->handle($user->id, null, $this->variant->id, 1);
        $order = (new Checkout)->handle($cart, [
            'recipient_name' => 'A', 'recipient_phone' => '09', 'address_line' => 'x',
        ], $user->id);

        $payload = [
            'provider' => 'ecpay', 'transaction_id' => 'T1',
            'order_code' => $order->code, 'amount' => $order->total,
            'status' => 'success', 'signature' => 'ok', 'raw' => [],
        ];
        $first = (new HandlePaymentCallback)->handle($payload, 'idem-1');
        $this->assertSame('processed', $first['status']);
        $this->assertSame(Order::S_PAID, $order->fresh()->status);

        $second = (new HandlePaymentCallback)->handle($payload, 'idem-1');
        $this->assertSame('already_processed', $second['status']);
        $this->assertSame(1, PaymentLog::where('order_id', $order->id)->count());

        Event::assertDispatched('order.paid');
    }

    public function test_payment_webhook_rejects_invalid_signature(): void
    {
        $user = User::factory()->create();
        $cart = (new AddToCart)->handle($user->id, null, $this->variant->id, 1);
        $order = (new Checkout)->handle($cart, [
            'recipient_name' => 'A', 'recipient_phone' => '09', 'address_line' => 'x',
        ], $user->id);

        $this->expectExceptionMessage('signature invalid');
        (new HandlePaymentCallback)->handle([
            'provider' => 'ecpay', 'transaction_id' => 'T2',
            'order_code' => $order->code, 'amount' => $order->total,
            'status' => 'success', 'signature' => 'invalid', 'raw' => [],
        ], 'idem-2');
    }

    public function test_order_transition_enforces_state_machine(): void
    {
        $order = Order::create([
            'code' => 'ORD1', 'status' => Order::S_DRAFT,
            'subtotal' => 100, 'discount' => 0, 'shipping_fee' => 0, 'total' => 100,
        ]);

        $this->expectExceptionMessage('not allowed');
        (new TransitionOrder)->handle($order, Order::S_SHIPPED);
    }

    public function test_order_transition_emits_events(): void
    {
        Event::fake();
        $order = Order::create([
            'code' => 'ORD2', 'status' => Order::S_PAID,
            'subtotal' => 100, 'discount' => 0, 'shipping_fee' => 0, 'total' => 100,
            'paid_at' => now(),
        ]);

        (new TransitionOrder)->handle($order, Order::S_PROCESSING);
        $shipped = (new TransitionOrder)->handle($order->fresh(), Order::S_SHIPPED);

        $this->assertSame(Order::S_SHIPPED, $shipped->status);
        $this->assertNotNull($shipped->shipped_at);
        Event::assertDispatched('order.shipped');
    }

    public function test_api_cart_add_endpoint(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $response = $this->postJson('/api/cart', ['variant_id' => $this->variant->id, 'qty' => 1]);
        $response->assertOk();
        $response->assertJsonStructure(['cart_id']);
    }

    public function test_api_cart_add_respects_out_of_stock(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $response = $this->postJson('/api/cart', ['variant_id' => $this->variant->id, 'qty' => 999]);
        $response->assertStatus(409);
        $response->assertJsonPath('code', 'OUT_OF_STOCK');
    }

    public function test_api_payment_callback_idempotent(): void
    {
        Event::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->postJson('/api/cart', ['variant_id' => $this->variant->id, 'qty' => 1]);
        $res = $this->postJson('/api/checkout', [
            'recipient_name' => 'A', 'recipient_phone' => '09', 'address_line' => 'x',
        ])->assertOk();
        $orderCode = $res->json('order_code');

        $payload = [
            'provider' => 'ecpay', 'transaction_id' => 'X1',
            'order_code' => $orderCode, 'amount' => $res->json('total'),
            'status' => 'success', 'signature' => 'ok',
        ];
        $r1 = $this->postJson('/api/payments/callback', $payload, ['X-Idempotency-Key' => 'webhook-1']);
        $r1->assertOk()->assertJsonPath('status', 'processed');

        $r2 = $this->postJson('/api/payments/callback', $payload, ['X-Idempotency-Key' => 'webhook-1']);
        $r2->assertOk()->assertJsonPath('status', 'already_processed');
    }

    public function test_admin_order_list_requires_permission(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/admin/orders')->assertStatus(403);
    }

    public function test_admin_order_list_returns_list_shape(): void
    {
        Sanctum::actingAs($this->userWithPermissions(['orders:view']));
        $this->getJson('/admin/orders')
            ->assertOk()
            ->assertJsonStructure(['items', 'page', 'per_page', 'total']);
    }

    public function test_guest_cart_add_creates_session_scoped_cart(): void
    {
        // 直接測 AddToCart Action — HTTP client 在測試環境沒
        // EnsureFrontendRequestsAreStateful 中介層可觸發，用 Action 層
        // 驗證語意最準確。
        $action = new \Modules\Commerce\Actions\AddToCart;
        $cart = $action->handle(userId: null, sessionId: 'guest-session-xyz', variantId: $this->variant->id, qty: 1);

        $this->assertNull($cart->user_id);
        $this->assertSame('guest-session-xyz', $cart->session_id);
        $this->assertSame(1, $cart->items()->count());
    }

    public function test_guest_cart_does_not_leak_authenticated_cart(): void
    {
        // 先建一個 auth user 的 cart
        $authUser = User::factory()->create();
        \Modules\Commerce\Models\Cart::create(['user_id' => $authUser->id]);

        // guest (不同 session) 加購 — 應建新 cart，不借用 authUser 的
        $action = new \Modules\Commerce\Actions\AddToCart;
        $guestCart = $action->handle(userId: null, sessionId: 'another-guest-session', variantId: $this->variant->id, qty: 1);

        $this->assertNull($guestCart->user_id);
        $this->assertNotEquals($authUser->id, $guestCart->user_id);
        $this->assertSame(2, \Modules\Commerce\Models\Cart::count());
    }

    public function test_add_to_cart_rejects_stateless_call_with_no_identity(): void
    {
        // 沒 userId 也沒 sessionId — 必須被擋，不准 unscoped 查
        $action = new \Modules\Commerce\Actions\AddToCart;
        $this->expectException(\App\Core\DomainException::class);
        $action->handle(userId: null, sessionId: null, variantId: $this->variant->id, qty: 1);
    }

    private function userWithPermissions(array $perms): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'r', 'slug' => 'r_'.uniqid()]);
        foreach ($perms as $p) {
            $role->permissions()->create(['permission_key' => $p]);
        }
        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
