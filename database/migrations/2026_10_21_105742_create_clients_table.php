<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            // unique() : un compte ne peut correspondre qu'à un seul client (relation 1–1)
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('adresse');
            $table->string('statut', 10)->default('ACTIF');
            $table->timestamps(); // created_at = date de création demandée par le CDC
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};