<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tournee_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournee_id')->constrained('tournees')->restrictOnDelete();
            $table->foreignId('colis_id')->constrained('colis')->restrictOnDelete();
            $table->unsignedSmallInteger('ordre')->nullable(); // ordre de passage
            $table->timestamps();

            // RM04 : un colis ne peut pas figurer deux fois dans la même tournée
            $table->unique(['tournee_id', 'colis_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tournee_details');
    }
};