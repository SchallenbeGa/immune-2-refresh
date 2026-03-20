<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('notebooks', 'slug')) {
            Schema::table('notebooks', function (Blueprint $table) {
                $table->string('slug')->after('name')->nullable();
            });
        }

        // Populate slugs using DB facade to avoid model fillable/guard issues
        $notebooks = DB::table('notebooks')->get();
        foreach ($notebooks as $notebook) {
            DB::table('notebooks')
                ->where('id', $notebook->id)
                ->update(['slug' => Str::slug($notebook->name)]);
        }

        // Make it required after population
        Schema::table('notebooks', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('notebooks', 'slug')) {
            Schema::table('notebooks', function (Blueprint $table) {
                $table->dropColumn('slug');
            });
        }
    }
};
