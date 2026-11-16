<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Enums\StatutLivreur;
use App\Models\Client;
use App\Models\Livreur;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Crée et modifie les comptes clients et livreurs.
 * Chaque opération touche deux tables (users + profil) : elle est donc faite en transaction.
 */
class CompteService
{
    public function creerClient(array $donnees): Client
    {
        return DB::transaction(function () use ($donnees) {
            $statut = StatutCompte::from($donnees['statut']);
            $user = $this->creerUtilisateur($donnees, Role::CLIENT, $statut);

            return $user->client()->create([
                'adresse' => $donnees['adresse'],
                'statut' => $statut,
            ]);
        });
    }

    public function modifierClient(Client $client, array $donnees): Client
    {
        return DB::transaction(function () use ($client, $donnees) {
            $statut = StatutCompte::from($donnees['statut']);

            $this->mettreAJourUtilisateur($client->user, $donnees, $statut);
            $client->update(['adresse' => $donnees['adresse'], 'statut' => $statut]);

            return $client;
        });
    }

    public function creerLivreur(array $donnees): Livreur
    {
        return DB::transaction(function () use ($donnees) {
            $statut = StatutLivreur::from($donnees['statut']);
            $user = $this->creerUtilisateur($donnees, Role::LIVREUR, $this->statutCompteDe($statut));

            return $user->livreur()->create([
                'type_vehicule' => $donnees['type_vehicule'],
                'numero_vehicule' => $donnees['numero_vehicule'],
                'statut' => $statut,
                'date_inscription' => now()->toDateString(),
            ]);
        });
    }

    public function modifierLivreur(Livreur $livreur, array $donnees): Livreur
    {
        $statut = StatutLivreur::from($donnees['statut']);

        // On ne retire pas un livreur de l'activité tant qu'il a une tournée à effectuer
        if ($livreur->statut === StatutLivreur::ACTIF
            && $statut !== StatutLivreur::ACTIF
            && $livreur->aUneTourneeActive()) {
            throw ValidationException::withMessages([
                'statut' => 'Ce livreur a une tournée planifiée ou en cours : réaffectez-la ou annulez-la avant de le désactiver.',
            ]);
        }

        return DB::transaction(function () use ($livreur, $donnees, $statut) {
            $this->mettreAJourUtilisateur($livreur->user, $donnees, $this->statutCompteDe($statut));
            $livreur->update([
                'type_vehicule' => $donnees['type_vehicule'],
                'numero_vehicule' => $donnees['numero_vehicule'],
                'statut' => $statut,
            ]);

            return $livreur;
        });
    }

    /** Un livreur INDISPONIBLE peut encore se connecter : seul INACTIF bloque le compte. */
    private function statutCompteDe(StatutLivreur $statut): StatutCompte
    {
        return $statut === StatutLivreur::INACTIF ? StatutCompte::INACTIF : StatutCompte::ACTIF;
    }

    private function creerUtilisateur(array $donnees, Role $role, StatutCompte $statut): User
    {
        $user = new User(Arr::only($donnees, ['nom', 'prenom', 'email', 'telephone', 'password']));

        // role et statut ne sont pas assignables en masse : on les fixe explicitement
        $user->role = $role;
        $user->statut = $statut;
        $user->save();

        return $user;
    }

    private function mettreAJourUtilisateur(User $user, array $donnees, StatutCompte $statut): void
    {
        $user->fill(Arr::only($donnees, ['nom', 'prenom', 'email', 'telephone']));

        // Un mot de passe vide signifie « ne pas le changer »
        if (! empty($donnees['password'])) {
            $user->password = $donnees['password'];
        }

        $user->statut = $statut;
        $user->save();
    }
}