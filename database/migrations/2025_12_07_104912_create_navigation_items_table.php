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
        Schema::create('navigation_items', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->string('url')->nullable();
            $table->string('type')->default('custom'); // custom, page, product, route
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->integer('order')->default(0);
            $table->string('location')->default('navbar'); // navbar, footer
            $table->timestamps();
        });

        // Seed Default Menu
        $now = now();
        DB::table('navigation_items')->insert([
            ['label' => 'Home', 'url' => '/', 'type' => 'custom', 'order' => 0, 'location' => 'navbar', 'created_at' => $now, 'updated_at' => $now],
            ['label' => 'Shop', 'url' => '/shop', 'type' => 'custom', 'order' => 1, 'location' => 'navbar', 'created_at' => $now, 'updated_at' => $now],
            ['label' => 'Blog', 'url' => '/articles', 'type' => 'custom', 'order' => 2, 'location' => 'navbar', 'created_at' => $now, 'updated_at' => $now],
            // Footer
            ['label' => 'Home', 'url' => '/', 'type' => 'custom', 'order' => 0, 'location' => 'footer', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('navigation_items');
    }
};
