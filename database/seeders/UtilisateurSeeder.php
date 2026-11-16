<?php

namespace Database\Seeders;

use App\Enums\StatutCompte;
use App\Enums\StatutLivreur;
use App\Models\Client;
use App\Models\Livreur;
use App\Models\User;
use Illuminate\Database\Seeder;

class UtilisateurSeeder extends Seeder
{
    public function run(): void
    {
        // Comptes d'administration (mot de passe de démonstration : « password »)
        User::factory()->administrateur()->create([
            'nom' => 'Rasoanaivo', 'prenom' => 'Mialy', 'email' => 'admin@gestion.test',
        ]);
        User::factory()->agent()->create([
            'nom' => 'Randria', 'prenom' => 'Tahina', 'email' => 'agent1@gestion.test',
        ]);
        User::factory()->agent()->create([
            'nom' => 'Rakotomalala', 'prenom' => 'Fidy', 'email' => 'agent2@gestion.test',
        ]);

        // 6 livreurs : 4 actifs, 1 inactif (compte inactif aussi), 1 indisponible
        $statuts = [
            StatutLivreur::ACTIF, StatutLivreur::ACTIF, StatutLivreur::ACTIF, StatutLivreur::ACTIF,
            StatutLivreur::INACTIF, StatutLivreur::INDISPONIBLE,
        ];

        foreach ($statuts as $i => $statut) {
            $fabrique = User::factory()->livreur();
            if ($statut === StatutLivreur::INACTIF) {
                $fabrique = $fabrique->inactif();
            }
            $user = $fabrique->create(['email' => 'livreur' . ($i + 1) . '@gestion.test']);

            Livreur::factory()->create(['user_id' => $user->id, 'statut' => $statut]);
        }

        // 15 clients : le dernier est inactif (compte inactif aussi)
        foreach (range(1, 15) as $i) {
            $inactif = $i === 15;
            $fabrique = User::factory()->client();
            if ($inactif) {
                $fabrique = $fabrique->inactif();
            }
            $user = $fabrique->create(['email' => "client{$i}@gestion.test"]);

            Client::factory()->create([
                'user_id' => $user->id,
                'statut' => $inactif ? StatutCompte::INACTIF : StatutCompte::ACTIF,
            ]);
        }
    }
}