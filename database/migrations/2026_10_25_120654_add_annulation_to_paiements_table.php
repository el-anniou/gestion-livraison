<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            // Traçabilité d'une annulation : qui, quand, pourquoi
            $table->foreignId('annule_par')->nullable()->after('statut')->constrained('users')->restrictOnDelete();
            $table->dateTime('annule_le')->nullable()->after('annule_par');
            $table->string('motif_annulation')->nullable()->after('annule_le');
        });
    }

    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('annule_par');
            $table->dropColumn(['annule_le', 'motif_annulation']);
        });
    }
};