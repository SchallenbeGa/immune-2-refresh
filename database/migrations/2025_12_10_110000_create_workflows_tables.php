<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('trigger_type'); // page_load, button_click, form_submit, etc.
            $table->json('trigger_config')->nullable(); // specific route, element ID, etc.
            $table->json('schema')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('workflow_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // action, condition, delay, etc.
            $table->string('action'); // send_email, limit, CRUD, etc.
            $table->json('config')->nullable();
            $table->json('position')->nullable(); // UI coordinates {x: 100, y: 100}
            $table->foreignId('next_node_id')->nullable()->constrained('workflow_nodes')->nullOnDelete();
            $table->foreignId('false_node_id')->nullable()->constrained('workflow_nodes')->nullOnDelete(); // for conditions
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_nodes');
        Schema::dropIfExists('workflows');
    }
};
