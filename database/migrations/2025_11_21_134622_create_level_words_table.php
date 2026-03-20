<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('level_words', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->constrained('levels')->onDelete('cascade');
            $table->foreignId('word_id')->constrained('words')->onDelete('cascade');
            $table->integer('difficulty')->default(1); // Optional: word difficulty
            $table->timestamps();

            $table->unique(['level_id', 'word_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('level_words');
    }
};
