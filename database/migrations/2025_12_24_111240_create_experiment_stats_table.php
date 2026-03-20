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
        Schema::create('experiment_stats', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('default'); // Experiment name/identifier
            $table->timestamp('started_at')->useCurrent();
            $table->integer('total_ticks')->default(0);
            $table->integer('total_conversations')->default(0);
            $table->integer('total_news_events')->default(0);
            $table->integer('total_interactions')->default(0);
            $table->json('metadata')->nullable(); // For extra stats
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('experiment_stats');
    }
};
