<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Models\Commande;
use App\Models\User;
use App\Services\CommandeStatutService;
use Illuminate\Auth\Access\Response;

class CommandePolicy
{
    public function __construct(private CommandeStatutService $statuts) {}

    private function estPersonnel(User $user): bool
    {
        return $user->aLeRole(Role::ADMINISTRATEUR, Role::AGENT);
    }

    public function viewAny(User $user): bool
    {
        return $this->estPersonnel($user) || $user->aLeRole(Role::CLIENT);
    }

    public function view(User $user, Commande $commande): Response|bool
    {
        if ($this->estPersonnel($user)) {
            return true;
        }

        // Un client ne voit que ses commandes. Pour toute autre, la commande « n'existe pas » (404).
        if ($user->aLeRole(Role::CLIENT) && $user->client?->id === $commande->client_id) {
            return true;
        }

        return Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $this->estPersonnel($user)
            || ($user->aLeRole(Role::CLIENT) && $user->client?->statut === StatutCompte::ACTIF);
    }

    public function update(User $user, Commande $commande): bool
    {
        return $this->estPersonnel($user);
    }

    public function confirmer(User $user, Commande $commande): bool
    {
        return $this->estPersonnel($user);
    }

    public function annuler(User $user, Commande $commande): bool
    {
        return $this->estPersonnel($user);
    }

    /**
     * Enregistrer un paiement : le personnel à l'agence, ou le livreur qui a livré
     * au moins un colis de la commande (paiement à la livraison).
     * Jamais lorsque tous les colis sont en échec de livraison : la livraison n'a pas abouti.
     */
    public function encaisser(User $user, Commande $commande): Response|bool
    {
        if ($this->estPersonnel($user)) {
            return ! $this->statuts->tousColisEnEchec($commande);
        }

        if ($user->aLeRole(Role::LIVREUR) && $user->livreur) {
            return $commande->aEteLivreePar($user->livreur) ? true : Response::denyAsNotFound();
        }

        return false;
    }

    public function delete(User $user, Commande $commande): bool
    {
        return $this->estPersonnel($user);
    }

    /** Faire avancer d'une étape tous les colis d'une commande (« Tout passer à : … »). */
    public function avancerColis(User $user, Commande $commande): bool
    {
        return $this->estPersonnel($user);
    }
}