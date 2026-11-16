<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commandes', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();      // CMD-2026-00001
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('zone_id')->constrained('zones')->restrictOnDelete();
            // Auteur de la saisie : client, agent ou administrateur
            $table->foreignId('cree_par')->constrained('users')->restrictOnDelete();
            $table->dateTime('date_commande');
            $table->string('adresse_depart');
            $table->string('adresse_destination');
            $table->string('type_livraison', 10)->default('STANDARD'); // STANDARD, EXPRESS
            $table->string('priorite', 10)->default('NORMALE');       // NORMALE, URGENTE
            $table->unsignedInteger('montant')->default(0);           // en Ar, calculé (RM08)
            $table->string('statut', 20)->default('EN_ATTENTE');
            $table->timestamps();

            $table->index(['client_id', 'statut']);
            $table->index('date_commande'); // filtre par période
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commandes');
    }
};