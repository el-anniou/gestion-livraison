<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();      // PAI-2026-00001
            $table->foreignId('commande_id')->constrained('commandes')->restrictOnDelete();
            $table->foreignId('saisi_par')->constrained('users')->restrictOnDelete(); // le livreur
            $table->unsignedInteger('montant');             // en Ar, égal au montant de la commande (RM07)
            $table->string('mode_paiement', 20);            // ESPECES, MOBILE_MONEY, CARTE, PAIEMENT_LIVRAISON
            $table->dateTime('date_paiement');
            $table->string('statut', 15)->default('EN_ATTENTE');
            $table->timestamps();

            $table->index(['commande_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};