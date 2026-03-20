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
        Schema::table('session_recordings', function (Blueprint $table) {
            $table->dropColumn('notification_sent');
            $table->integer('notification_level')->default(0)->after('video_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('session_recordings', function (Blueprint $table) {
            $table->dropColumn('notification_level');
            $table->boolean('notification_sent')->default(false)->after('video_status');
        });
    }
};
