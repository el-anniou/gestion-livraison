<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarifs', function (Blueprint $table) {
            $table->id();
            // NULL = tarif général, applicable à toute zone sans tarif propre
            $table->foreignId('zone_id')->nullable()->constrained('zones')->restrictOnDelete();
            $table->decimal('poids_min', 8, 2); // borne basse exclue
            $table->decimal('poids_max', 8, 2); // borne haute incluse
            $table->unsignedInteger('prix');    // prix de la tranche, par colis, en Ar
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->index(['zone_id', 'actif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarifs');
    }
};