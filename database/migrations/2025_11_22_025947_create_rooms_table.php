<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g., 6-character room code
            $table->string('language')->nullable(); // e.g., 'en', 'mixed', etc.
            $table->integer('level_count')->default(3);
            $table->enum('status', ['waiting', 'started', 'finished'])->default('waiting');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
