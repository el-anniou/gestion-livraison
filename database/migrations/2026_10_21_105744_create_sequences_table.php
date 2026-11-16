<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sequences', function (Blueprint $table) {
            $table->id();
            $table->string('prefixe', 5);                 // CMD, COL, TOU, PAI
            $table->unsignedSmallInteger('annee');
            $table->unsignedInteger('derniere_valeur')->default(0);
            $table->timestamps();

            $table->unique(['prefixe', 'annee']); // un seul compteur par préfixe et par année
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sequences');
    }
};