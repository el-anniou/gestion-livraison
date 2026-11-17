<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Models\Client;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Inscription libre d'un client : un compte client, jamais un autre rôle.
 * Le rôle et le statut ne viennent jamais de la requête : ils sont posés ici.
 */
class InscriptionClientService
{
    public function inscrire(array $donnees): User
    {
        return DB::transaction(function () use ($donnees) {
            $user = new User();

            $user->forceFill([
                'prenom' => $donnees['prenom'],
                'nom' => $donnees['nom'],
                'email' => $donnees['email'],
                'telephone' => $donnees['telephone'],
                'role' => Role::CLIENT->value,
                'statut' => StatutCompte::ACTIF->value,
                'password' => Hash::make($donnees['password']),
                // Aucun e-mail de confirmation n'est envoyé : le compte est actif tout de suite
                'email_verified_at' => now(),
            ])->save();

            Client::forceCreate([
                'user_id' => $user->id,
                'adresse' => $donnees['adresse'],
                'statut' => StatutCompte::ACTIF->value,
            ]);

            return $user;
        });
    }
}