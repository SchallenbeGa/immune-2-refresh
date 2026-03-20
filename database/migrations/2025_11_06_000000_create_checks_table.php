<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type'); // http, database, content, api, etc.
            $table->json('config')->nullable();
            $table->integer('frequency')->default(5); // minutes
            $table->timestamp('next_run_at')->nullable();
            $table->boolean('active')->default(true);
            $table->integer('consecutive_failures')->default(0);
            $table->integer('alert_threshold')->default(1); // how many consecutive failures before alert
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checks');
    }
};
