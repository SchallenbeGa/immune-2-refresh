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
        Schema::create('scene_objects', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // tree, rock, sign, etc
            $table->json('position'); // {x, y, z}
            $table->json('rotation')->nullable(); // {x, y, z}
            $table->json('scale')->nullable(); // {x, y, z}
            $table->json('config')->nullable(); // Extra properties: model, color, interactivity
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scene_objects');
    }
};
