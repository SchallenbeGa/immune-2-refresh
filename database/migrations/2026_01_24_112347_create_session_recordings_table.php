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
        Schema::dropIfExists('session_recordings');
        Schema::create('session_recordings', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_id')->index();
            $table->string('shop_domain')->index();
            $table->longText('events')->nullable(); // Storing as JSON but using longText to ensure capacity
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('session_recordings');
    }
};
