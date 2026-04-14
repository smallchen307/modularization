<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 255)->unique();
            $table->string('name', 255);
            $table->text('description')->nullable();
            // JSON array of field definitions: [{name, type, required, max, ...}]
            $table->json('schema');
            // Optional list of email addresses to notify on new submission
            $table->json('notify_emails')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('form_id');
            // Raw submitted field values
            $table->json('data');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            // Null when submitted by an unauthenticated visitor
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->timestamp('submitted_at');

            $table->index(['form_id', 'submitted_at'], 'form_submissions_form_submitted');

            $table->foreign('form_id')->references('id')->on('forms')->cascadeOnDelete();
            $table->foreign('submitted_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('forms');
    }
};
