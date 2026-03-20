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
        Schema::create('keywords', function (Blueprint $table) {
            $table->id();
            $table->string('term')->unique();
            $table->integer('volume')->nullable();
            $table->integer('difficulty')->nullable(); // 0-100
            $table->decimal('cpc', 8, 2)->nullable();
            $table->enum('intent', ['informational', 'commercial', 'transactional', 'navigational'])->nullable();
            $table->boolean('is_tracked')->default(true);
            $table->foreignId('article_id')->nullable()->constrained('articles')->onDelete('set null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('keywords');
    }
};
