<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // FAQ categories table — created first so faqs can reference it
        Schema::create('faq_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 255)->unique();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->integer('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // FAQs table with category foreign key, locale and sort support
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('question', 500);
            // Rich text HTML stored as LONGTEXT
            $table->longText('answer');
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            // Locale key, 'default' means no specific locale
            $table->string('locale', 20)->nullable()->default('default');
            $table->timestamps();

            // Optimise public listing (active + ordered)
            $table->index(['is_active', 'sort'], 'faqs_is_active_sort');
            // Optimise category filtering
            $table->index(['category_id', 'sort'], 'faqs_category_id_sort');

            $table->foreign('category_id')->references('id')->on('faq_categories')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('faq_categories');
    }
};
