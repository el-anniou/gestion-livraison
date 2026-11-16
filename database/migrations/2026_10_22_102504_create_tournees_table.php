<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('livraisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('colis_id')->constrained('colis')->restrictOnDelete();
            $table->foreignId('tournee_id')->constrained('tournees')->restrictOnDelete();
            $table->string('issue', 10);                      // SUCCES, ECHEC
            $table->dateTime('date_heure');
            $table->string('nom_receptionnaire', 150)->nullable(); // obligatoire si SUCCES (Form Request)
            $table->text('commentaire')->nullable();
            $table->string('signature_path')->nullable();
            $table->string('photo_path')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('motif_echec', 30)->nullable();   // obligatoire si ECHEC (Form Request)
            $table->timestamps();

            $table->index(['colis_id', 'date_heure']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('livraisons');
    }
};