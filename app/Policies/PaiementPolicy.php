<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PaiementPolicy
{
    private function estPersonnel(User $user): bool
    {
        return $user->aLeRole(Role::ADMINISTRATEUR, Role::AGENT);
    }

    public function viewAny(User $user): bool
    {
        return $this->estPersonnel($user) || $user->aLeRole(Role::CLIENT);
    }

    public function view(User $user, Paiement $paiement): Response|bool
    {
        if ($this->estPersonnel($user)) {
            return true;
        }

        if ($user->aLeRole(Role::CLIENT) && $user->client?->id === $paiement->commande->client_id) {
            return true;
        }

        return Response::denyAsNotFound();
    }

    /**
     * Encaisser : le livreur qui a livré au moins un colis de la commande,
     * ou l'administrateur (dépannage si le livreur n'a pas pu saisir le paiement).
     */
    public function encaisser(User $user, Commande $commande): Response|bool
    {
        if ($user->aLeRole(Role::ADMINISTRATEUR)) {
            return true;
        }

        if ($user->aLeRole(Role::LIVREUR) && $user->livreur) {
            return $commande->aEteLivreePar($user->livreur) ? true : Response::denyAsNotFound();
        }

        return false;
    }

    public function annuler(User $user, Paiement $paiement): bool
    {
        return $this->estPersonnel($user);
    }

    public function valider(User $user, Paiement $paiement): bool
    {
        return $this->estPersonnel($user);
    }
}