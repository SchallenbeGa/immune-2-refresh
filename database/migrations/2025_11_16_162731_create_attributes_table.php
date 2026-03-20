<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. Color, Size, Storage
            $table->string('slug')->unique(); // e.g. color, size, storage
            $table->enum('type', ['text', 'number', 'boolean', 'select', 'json'])->default('text');
            $table->json('options')->nullable(); // used for select dropdown
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attributes');
    }
};
