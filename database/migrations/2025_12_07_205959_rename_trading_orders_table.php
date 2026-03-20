<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rename existing orders table to trade_orders
        Schema::rename('orders', 'trade_orders');
    }

    public function down(): void
    {
        Schema::rename('trade_orders', 'orders');
    }
};
