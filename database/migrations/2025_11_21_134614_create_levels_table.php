<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('levels', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();       // e.g., "Level 1"
            $table->foreignId('language_id')->constrained('languages')->onDelete('cascade');
            $table->json('letters');                  // Grid letters e.g., ["C","A","T","S"]
            $table->integer('xp_reward')->default(10);
            $table->string('theme')->nullable();      // Optional: food, animals, verbs
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('levels');
    }
};
