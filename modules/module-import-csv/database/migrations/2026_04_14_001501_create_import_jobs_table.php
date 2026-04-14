<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('resource_key');
            // Path to the uploaded file (may be null if file was ephemeral)
            $table->string('file_path')->nullable();
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->integer('total_rows')->default(0);
            $table->integer('success_rows')->default(0);
            $table->integer('failed_rows')->default(0);
            // Per-row failure details: [{row_index, error_message, raw}]
            $table->json('errors')->nullable();
            $table->unsignedBigInteger('imported_by')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('imported_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['resource_key', 'status', 'created_at'], 'import_jobs_resource_status_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_jobs');
    }
};
