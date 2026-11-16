<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tournees', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();      // TOU-2026-00001
            $table->foreignId('livreur_id')->constrained('livreurs')->restrictOnDelete();
            // Agent ou administrateur qui a créé la tournée
            $table->foreignId('cree_par')->constrained('users')->restrictOnDelete();
            $table->date('date_tournee');
            $table->time('heure_depart');
            $table->time('heure_fin');                      // même jour : heure_fin > heure_depart
            $table->string('statut', 15)->default('PLANIFIEE');
            $table->timestamps();

            // Sert au contrôle de chevauchement (RM10)
            $table->index(['livreur_id', 'date_tournee']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tournees');
    }
};