<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_transition_histories', function (Blueprint $table) {
            $table->id();
            $table->string('resource_type');
            $table->unsignedBigInteger('resource_id');
            $table->string('state_field')->default('status');
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->string('transition_label')->nullable();
            $table->text('comment')->nullable();
            $table->json('meta')->nullable();
            $table->unsignedBigInteger('transitioned_by')->nullable();
            $table->timestamp('transition_at');
            $table->timestamps();

            $table->index(['resource_type', 'resource_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_transition_histories');
    }
};
