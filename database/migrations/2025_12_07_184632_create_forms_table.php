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
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->foreignId('data_model_id')->nullable()->constrained('data_models')->nullOnDelete();
            $table->string('name');
            $table->string('type')->default('email'); // email, create_record, auth_login, etc.
            $table->json('fields')->nullable(); // Array of field definitions
            $table->json('settings')->nullable(); // Redirects, messages, etc.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forms');
    }
};
