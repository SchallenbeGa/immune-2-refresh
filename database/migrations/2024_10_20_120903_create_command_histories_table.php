<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCommandHistoriesTable extends Migration
{
    public function up()
    {
        Schema::create('command_histories', function (Blueprint $table) {
            $table->id();
            $table->string('command');
            $table->text('output');
            $table->boolean('success');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('command_histories');
    }
}
