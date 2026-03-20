<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shake_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained(
                (new \App\Domains\Identity\Models\User)->getTable()
            )->nullOnDelete();
            $table->string('page_url', 512);
            $table->string('error_message', 1000);
            $table->json('error_context')->nullable();
            $table->string('source', 32)->default('chat_widget');
            $table->string('status', 16)->default('new');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shake_logs');
    }
};
