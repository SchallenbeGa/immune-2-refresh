<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('session_recording_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_recording_id')->constrained('session_recordings')->onDelete('cascade');
            $table->integer('chunk_index')->default(0);
            $table->longText('events'); // Store partial JSON array
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('session_recording_chunks');
    }
};
