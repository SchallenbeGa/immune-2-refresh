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
        Schema::create('scene_triggers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('zone'); // zone, interact
            $table->json('position'); // {x, y, z}
            $table->float('radius')->default(2.0);
            $table->unsignedBigInteger('workflow_id')->nullable();
            $table->string('message')->nullable(); // Optional text to show when triggered
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scene_triggers');
    }
};
