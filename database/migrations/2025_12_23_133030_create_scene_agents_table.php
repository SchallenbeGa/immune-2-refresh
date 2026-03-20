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
        Schema::create('scene_agents', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type'); // e.g., 'bear', 'deer', 'raccoon'
            $table->json('position')->nullable(); // {x, y, z}
            $table->json('rotation')->nullable(); // {x, y, z}
            $table->json('config')->nullable(); // Extra properties: behavior, animations
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scene_agents');
    }
};
