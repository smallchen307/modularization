<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('url');
            $table->string('mime', 128);
            $table->unsignedBigInteger('size');
            $table->string('original_name');
            // meta holds sha256 and any future extensible metadata
            $table->json('meta')->nullable();
            // nullable so unauthenticated or system uploads are allowed
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
