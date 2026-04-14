<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_definitions', function (Blueprint $table) {
            $table->id();
            // Lowercase slug uniquely identifies a form across the system
            $table->string('form_key', 100)->unique();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('redirect_url', 500)->nullable();
            // JSON array of email addresses notified on each submission
            $table->json('notification_emails')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->index('is_active', 'form_definitions_is_active');
        });

        Schema::create('form_fields', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('form_id');
            $table->string('field_key', 100);
            $table->string('label', 255);
            // Supported field types for dynamic form rendering
            $table->string('type', 20);
            // JSON array of selectable options (select / radio / checkbox)
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->integer('sort')->default(0);
            // JSON object of additional Laravel validation rules
            $table->json('validation_rules')->nullable();
            $table->timestamps();

            $table->unique(['form_id', 'field_key'], 'form_fields_form_field_key');
            $table->index(['form_id', 'sort'], 'form_fields_form_sort');

            $table->foreign('form_id')->references('id')->on('form_definitions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_fields');
        Schema::dropIfExists('form_definitions');
    }
};
