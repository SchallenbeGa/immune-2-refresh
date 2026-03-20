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
        Schema::create('site_texts', function (Blueprint $table) {
            $table->id();
            $table->string('key')->index();        // e.g. homepage_heading
            $table->string('lang', 10)->index();   // e.g. en, fr, es
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['key', 'lang']);
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_texts');
    }
};
