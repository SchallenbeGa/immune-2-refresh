<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSiteSettingVersionsTable extends Migration
{
    public function up()
    {
        Schema::create('site_setting_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_setting_id')->nullable();
            $table->string('key')->index();
            $table->string('type')->nullable();
            $table->longText('value')->nullable();
            $table->json('meta')->nullable();
            $table->unsignedBigInteger('user_id')->nullable(); // who changed it
            $table->text('note')->nullable();
            $table->timestamps();

            $table->foreign('site_setting_id')->references('id')->on('site_settings')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('site_setting_versions');
    }
}
