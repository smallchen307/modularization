<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            // Nullable — when set, the row belongs to a specific model instance (FR-I18N-008).
            $table->string('translatable_type')->nullable();
            $table->unsignedBigInteger('translatable_id')->nullable();
            $table->string('locale', 10);
            // Namespace groups related keys (e.g. 'common', 'auth', 'checkout').
            $table->string('namespace', 100)->default('common');
            $table->string('key', 255);
            $table->text('value');
            $table->timestamps();

            // Global translations: unique per (locale, namespace, key) when model columns are null.
            // SQLite does not enforce partial unique indexes, so we use a composite unique that
            // includes translatable_* columns — application layer enforces null-subset semantics.
            $table->unique(['locale', 'namespace', 'key', 'translatable_type', 'translatable_id'], 'translations_unique');

            // Speed up "give me all translations for model X in locale Y".
            $table->index(['translatable_type', 'translatable_id', 'locale'], 'translations_morph_locale');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
