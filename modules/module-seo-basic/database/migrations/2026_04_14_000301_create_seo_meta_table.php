<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_meta', function (Blueprint $table) {
            $table->id();
            $table->string('route_key');
            // Sentinel 'default' represents the unlocalized fallback so
            // unique(route_key, locale) is reliable across engines that
            // allow multiple NULLs in a unique key.
            $table->string('locale', 10)->default('default');
            $table->string('title', 180);
            $table->string('description', 500)->nullable();
            $table->unsignedBigInteger('og_image_file_id')->nullable();
            $table->string('canonical_url', 2048)->nullable();
            $table->timestamps();

            $table->unique(['route_key', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_meta');
    }
};
