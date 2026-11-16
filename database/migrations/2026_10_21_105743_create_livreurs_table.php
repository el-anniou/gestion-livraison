<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('livreurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('type_vehicule', 20);   // MOTO, VOITURE, CAMION, AUTRE
            $table->string('numero_vehicule', 30);
            $table->string('statut', 15)->default('ACTIF'); // ACTIF, INACTIF, INDISPONIBLE
            $table->date('date_inscription');      // renseignée par le code (pas de valeur par défaut SQL)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('livreurs');
    }
};