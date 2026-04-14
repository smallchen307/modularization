<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('action', ['create', 'update', 'delete', 'transition', 'other']);
            $table->string('resource_type');
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('event_name');
            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'audit_logs_user_created');
            $table->index(['resource_type', 'resource_id'], 'audit_logs_resource');
            $table->index(['event_name', 'created_at'], 'audit_logs_event_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
