<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sso_providers', function (Blueprint $table) {
            $table->id();

            // "key" is the internal identifier used in URLs (google, github, azure, ... )
            $table->string('key')->unique();

            // Display name (Google, GitHub, Microsoft, etc.)
            $table->string('name');

            // OAuth credentials (stored encrypted)
            $table->text('client_id');
            $table->text('client_secret');

            // UI customizations
            $table->string('class')->nullable();   // button CSS class
            $table->text('svg')->nullable();       // icon SVG or text label

            $table->boolean('enabled')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sso_providers');
    }
};
