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
        Schema::table('workflows', function (Blueprint $table) {
            $table->string('type')->default('automation')->index(); // 'automation', 'utility', 'agent'
            $table->string('icon')->nullable(); // Bootstrap icon class, e.g., 'bi-tools'
            $table->text('description')->nullable();
            $table->string('group')->nullable(); // For UI grouping, e.g., 'Utilities', 'Agents'
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('workflows', function (Blueprint $table) {
            $table->dropColumn(['type', 'icon', 'description', 'group']);
        });
    }
};
