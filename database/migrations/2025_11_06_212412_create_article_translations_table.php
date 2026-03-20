<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_translations', function (Blueprint $table) {
            $table->id();

            // Link to the article
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();

            // Language code, e.g., 'en', 'fr', 'es'
            $table->string('lang', 5);

            // Translated content
            // Translated content
            $table->string('slug');

            // SEO Fields
            $table->string('target_keyword')->nullable();
            $table->enum('search_intent', ['informational', 'commercial', 'transactional', 'navigational'])->nullable();
            $table->integer('seo_score')->default(0);
            $table->string('target_persona')->nullable();

            $table->string('title');
            $table->text('description')->nullable();
            $table->text('excerpt')->nullable();
            $table->longText('body');
            $table->json('content')->nullable();

            $table->string('audio_path')->nullable();
            $table->string('video_path')->nullable();

            $table->timestamps();

            // Prevent duplicate translations for the same article/lang
            $table->unique(['article_id', 'lang']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_translations');
    }
};
