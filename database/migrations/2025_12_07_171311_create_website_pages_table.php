<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('website_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained('websites')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->json('content')->nullable(); // GrapesJS/builder structure
            $table->json('styles')->nullable();  // Page-specific styles
            $table->json('meta')->nullable();    // SEO meta tags
            $table->integer('position')->default(0);
            $table->boolean('is_homepage')->default(false);
            $table->boolean('is_published')->default(false);
            $table->integer('x_pos')->nullable();
            $table->integer('y_pos')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('website_id');
            $table->index('slug');
            $table->unique(['website_id', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('website_pages');
    }
};
