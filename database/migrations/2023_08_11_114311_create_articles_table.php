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
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            // Changed from constrained to nullable in later migration, squashed here.
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->string('type')->default('post')->index();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('sku')->nullable();
            $table->integer('inventory')->default(0);

            $table->foreignId('section_id')->nullable()->constrained('sections')->onDelete('set null');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_public')->default(false);

            // SEO Fields
            $table->enum('monetization_type', ['none', 'ads', 'affiliate', 'lead_gen', 'product'])->default('none');
            $table->integer('monetization_potential')->default(0); // 0-100
            $table->integer('content_equity_score')->default(0); // 0-100

            $table->unsignedBigInteger('views')->default(0);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
