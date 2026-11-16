<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historique_statuts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('colis_id')->constrained('colis')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete(); // auteur du changement
            $table->string('ancien_statut', 20)->nullable();  // NULL à la création du colis
            $table->string('nouveau_statut', 20);
            // Pas de updated_at : une ligne d'historique n'est jamais modifiée (RM06)
            $table->timestamp('created_at')->useCurrent();

            $table->index(['colis_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historique_statuts');
    }
};