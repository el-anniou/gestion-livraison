<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colis', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();      // COL-2026-00001
            $table->foreignId('commande_id')->constrained('commandes')->restrictOnDelete();
            $table->string('description');
            $table->decimal('poids', 8, 2);                 // en kg
            $table->decimal('longueur', 8, 2)->nullable();  // en cm
            $table->decimal('largeur', 8, 2)->nullable();
            $table->decimal('hauteur', 8, 2)->nullable();
            $table->unsignedInteger('valeur_declaree')->default(0);
            $table->boolean('fragile')->default(false);
            $table->string('statut', 20)->default('CREE')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('colis');
    }
};