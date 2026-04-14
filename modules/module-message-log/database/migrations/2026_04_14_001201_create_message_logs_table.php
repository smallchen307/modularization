<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('channel', ['email', 'line', 'sms', 'inapp']);
            $table->string('template_key')->nullable();
            $table->string('recipient', 500);
            $table->string('subject', 500)->nullable();
            $table->text('body_preview')->nullable();
            $table->enum('status', ['sent', 'failed', 'retried'])->default('sent');
            $table->text('error_message')->nullable();
            $table->unsignedInteger('retry_count')->default(0);
            $table->string('related_type')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('attempted_at')->nullable();
            $table->timestamps();

            $table->index(['channel', 'status', 'created_at'], 'message_logs_channel_status_created');
            $table->index(['related_type', 'related_id'], 'message_logs_related');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_logs');
    }
};
