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
        Schema::create('data_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_model_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('type'); // text, number, boolean, date, image, file, relation, json
            $table->json('options')->nullable(); // default value, min, max, etc.
            $table->integer('order')->default(0);
            $table->boolean('is_required')->default(false);
            $table->boolean('is_unique')->default(false);
            $table->boolean('is_system')->default(false); // e.g. 'id', 'created_at'
            $table->json('validation_rules')->nullable();
            $table->timestamps();

            $table->unique(['data_model_id', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_fields');
    }
};
