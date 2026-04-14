<?php

namespace Modules\Invoice\Tests\Contract;

use App\Core\DomainException;
use App\Core\EventBus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Commerce\Models\Order;
use Modules\Invoice\Actions\CreateAllowance;
use Modules\Invoice\Actions\IssueInvoice;
use Modules\Invoice\Actions\VoidInvoice;
use Modules\Invoice\Models\Invoice;
use Modules\Invoice\Module;
use Modules\Invoice\Services\InvoiceProvider;
use Modules\Invoice\Services\UniformNumberValidator;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

class InvoiceModuleTest extends TestCase
{
    use RefreshDatabase;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->order = Order::create([
            'code' => 'ORDTEST', 'status' => Order::S_PAID,
            'subtotal' => 1000, 'discount' => 0, 'shipping_fee' => 0, 'total' => 1000,
            'paid_at' => now(),
        ]);
    }

    public function test_module_manifest(): void
    {
        $m = new Module;
        $this->assertSame('module-invoice', $m->code());
        $this->assertContains('invoice.issued', $m->emits());
        $this->assertContains('invoice.voided', $m->emits());
        $this->assertContains('invoice.allowance_created', $m->emits());
        $this->assertArrayHasKey('order.paid', $m->listens());
    }

    public function test_uniform_number_validator_accepts_valid(): void
    {
        // Known-valid Taiwan VAT IDs (verified by MOF checksum)
        $this->assertTrue(UniformNumberValidator::isValid('04595257'));
    }

    public function test_uniform_number_validator_rejects_invalid(): void
    {
        $this->assertFalse(UniformNumberValidator::isValid('12345678'));
        $this->assertFalse(UniformNumberValidator::isValid('abc'));
        $this->assertFalse(UniformNumberValidator::isValid('1234'));
    }

    public function test_issue_invoice_creates_record_and_emits_event(): void
    {
        Event::fake();
        $invoice = (new IssueInvoice(app(InvoiceProvider::class)))->handle([
            'order_id' => $this->order->id,
            'amount' => 1000,
            'invoice_type' => 'personal',
            'carrier_type' => 'phone_barcode',
            'carrier_id' => '/ABC+123',
        ]);

        $this->assertSame(Invoice::S_ISSUED, $invoice->status);
        $this->assertNotEmpty($invoice->invoice_number);
        Event::assertDispatched('invoice.issued');
    }

    public function test_issue_invoice_rejects_invalid_tax_id(): void
    {
        $this->expectException(DomainException::class);
        (new IssueInvoice(app(InvoiceProvider::class)))->handle([
            'order_id' => $this->order->id,
            'amount' => 1000,
            'invoice_type' => 'company',
            'tax_id' => '12345678',
        ]);
    }

    public function test_issue_invoice_prevents_duplicate_for_same_order(): void
    {
        (new IssueInvoice(app(InvoiceProvider::class)))->handle([
            'order_id' => $this->order->id,
            'amount' => 1000,
            'invoice_type' => 'personal',
        ]);

        $this->expectExceptionMessage('already exists');
        (new IssueInvoice(app(InvoiceProvider::class)))->handle([
            'order_id' => $this->order->id,
            'amount' => 1000,
            'invoice_type' => 'personal',
        ]);
    }

    public function test_void_invoice_within_window(): void
    {
        Event::fake();
        $invoice = (new IssueInvoice(app(InvoiceProvider::class)))->handle([
            'order_id' => $this->order->id,
            'amount' => 1000,
            'invoice_type' => 'personal',
        ]);

        $voided = (new VoidInvoice(app(InvoiceProvider::class)))->handle($invoice, 'customer request');
        $this->assertSame(Invoice::S_VOIDED, $voided->status);
        Event::assertDispatched('invoice.voided');
    }

    public function test_void_invoice_rejected_outside_window(): void
    {
        $invoice = (new IssueInvoice(app(InvoiceProvider::class)))->handle([
            'order_id' => $this->order->id,
            'amount' => 1000,
            'invoice_type' => 'personal',
        ]);
        // Backdate issued_at beyond 7 days.
        $invoice->update(['issued_at' => now()->subDays(10)]);

        $this->expectExceptionMessage('7 天作廢期限');
        (new VoidInvoice(app(InvoiceProvider::class)))->handle($invoice->fresh());
    }

    public function test_allowance_action(): void
    {
        Event::fake();
        $invoice = (new IssueInvoice(app(InvoiceProvider::class)))->handle([
            'order_id' => $this->order->id,
            'amount' => 1000,
            'invoice_type' => 'personal',
        ]);

        $allowance = (new CreateAllowance(app(InvoiceProvider::class)))->handle($invoice, 300, '部分退款');
        $this->assertSame(300, $allowance->amount);
        $this->assertSame(Invoice::S_ALLOWANCE, $invoice->fresh()->status);
        Event::assertDispatched('invoice.allowance_created');
    }

    public function test_allowance_rejects_overflow(): void
    {
        $invoice = (new IssueInvoice(app(InvoiceProvider::class)))->handle([
            'order_id' => $this->order->id,
            'amount' => 1000,
            'invoice_type' => 'personal',
        ]);

        $this->expectExceptionMessage('out of range');
        (new CreateAllowance(app(InvoiceProvider::class)))->handle($invoice, 2000);
    }

    public function test_order_paid_listener_auto_issues(): void
    {
        // Fresh order paid event -> invoice auto-created
        EventBus::emit('order.paid', ['order_id' => $this->order->id, 'order_code' => $this->order->code]);

        $this->assertDatabaseHas('invoices', [
            'order_id' => $this->order->id,
            'status' => Invoice::S_ISSUED,
        ]);
    }

    public function test_admin_list_requires_permission(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/admin/invoices')->assertStatus(403);
    }

    public function test_admin_list_returns_list_shape(): void
    {
        Sanctum::actingAs($this->userWithPermissions(['invoices:view']));
        $this->getJson('/admin/invoices')
            ->assertOk()
            ->assertJsonStructure(['items', 'page', 'per_page', 'total']);
    }

    public function test_void_endpoint_requires_permission(): void
    {
        $invoice = (new IssueInvoice(app(InvoiceProvider::class)))->handle([
            'order_id' => $this->order->id,
            'amount' => 1000,
            'invoice_type' => 'personal',
        ]);

        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/invoices/{$invoice->id}/void")->assertStatus(403);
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
