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
        Schema::create('custom_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('slug');
            $table->string('icon')->nullable();
            $table->json('fields')->nullable(); // Definitions: [{name, type, label}]
            $table->json('relationships')->nullable();
            $table->timestamps();

            // Unique slug per website
            $table->unique(['website_id', 'slug']);
        });

        Schema::create('custom_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('custom_model_id')->constrained('custom_models')->cascadeOnDelete();
            $table->json('data')->nullable(); // The actual content value key-pairs
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_entries');
        Schema::dropIfExists('custom_models');
    }
};
