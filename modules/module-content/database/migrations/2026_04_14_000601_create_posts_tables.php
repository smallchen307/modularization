<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Categories table — created first so posts can reference it
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('slug', 255)->unique();
            $table->text('description')->nullable();
            // Nullable self-reference for nested category trees
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->integer('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('parent_id')->references('id')->on('categories')->nullOnDelete();
        });

        // Posts table with full content management fields
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->text('excerpt')->nullable();
            // Rich text HTML/JSON body stored as LONGTEXT
            $table->longText('body');
            $table->unsignedBigInteger('cover_image_file_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            // Status enum: draft | published | archived
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('author_id')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->integer('sort')->default(0);
            // Locale key, 'default' means no specific locale
            $table->string('locale', 20)->nullable()->default('default');
            $table->softDeletes();
            $table->timestamps();

            // Optimise public listing (most common query)
            $table->index(['status', 'published_at'], 'posts_status_published_at');
            // Optimise category filtering
            $table->index('category_id', 'posts_category_id');

            $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
        Schema::dropIfExists('categories');
    }
};
