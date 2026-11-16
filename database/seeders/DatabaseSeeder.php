<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Attention : ne pas ajouter « use WithoutModelEvents ».
    // Il désactiverait l'événement « creating » qui génère les références (trait GenereReference).
    public function run(): void
    {
        $this->call([
            TarificationSeeder::class,
            UtilisateurSeeder::class,
            OperationsSeeder::class,
        ]);
    }
}