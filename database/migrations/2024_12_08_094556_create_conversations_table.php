<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateConversationsTable extends Migration
{
    public function up()
    {
        // Migration pour la table des conversations
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();  // Identifiant unique de la conversation
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');  // Lien avec l'utilisateur
            $table->string('title')->nullable();  // Optionnel : un titre pour la conversation
            $table->timestamps();  // Timestamps pour la création et la mise à jour
        });
    }

    public function down()
    {
        Schema::dropIfExists('requests');
    }
}
