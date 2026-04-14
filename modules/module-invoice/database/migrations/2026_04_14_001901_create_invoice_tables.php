<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->string('invoice_number')->nullable()->unique();
            $table->string('status')->default('pending_issue');
            $table->string('provider')->default('ecpay');
            $table->string('invoice_type');            // personal | company | donate
            $table->string('carrier_type')->nullable(); // phone_barcode | natural_person | none
            $table->string('carrier_id')->nullable();
            $table->string('tax_id')->nullable();
            $table->string('company_name')->nullable();
            $table->string('donate_code')->nullable();
            $table->integer('amount');
            $table->integer('tax')->default(0);
            $table->string('provider_invoice_id')->nullable();
            $table->json('raw_response')->nullable();
            $table->unsignedInteger('issue_attempts')->default(0);
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->timestamps();
            $table->unique('order_id'); // One invoice lifecycle per order.
            $table->index(['order_id', 'status']);
        });

        Schema::create('invoice_allowances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->integer('amount');
            $table->string('reason')->nullable();
            $table->string('provider_allowance_id')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_allowances');
        Schema::dropIfExists('invoices');
    }
};
