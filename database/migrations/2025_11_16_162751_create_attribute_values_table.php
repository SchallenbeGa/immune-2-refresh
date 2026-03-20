<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $table->text('value')->nullable(); // always store as text, cast later
            $table->timestamps();

            $table->unique(['product_id', 'attribute_id']); // avoid duplicates
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attribute_values');
    }
};
