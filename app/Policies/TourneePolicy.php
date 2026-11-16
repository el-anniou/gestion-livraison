<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Tournee;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Http\RedirectResponse;
use App\Services\SuppressionService;

class TourneePolicy
{
    private function estPersonnel(User $user): bool
    {
        return $user->aLeRole(Role::ADMINISTRATEUR, Role::AGENT);
    }

    private function estLeLivreurDe(User $user, Tournee $tournee): bool
    {
        return $user->aLeRole(Role::LIVREUR) && $user->livreur?->id === $tournee->livreur_id;
    }

    /** Liste de gestion : le personnel seulement. Le livreur a sa propre liste, limitée à ses tournées. */
    public function viewAny(User $user): bool
    {
        return $this->estPersonnel($user);
    }

    public function view(User $user, Tournee $tournee): Response|bool
    {
        if ($this->estPersonnel($user) || $this->estLeLivreurDe($user, $tournee)) {
            return true;
        }

        // Pour un livreur qui n'en est pas le titulaire, la tournée « n'existe pas » (404)
        return Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $this->estPersonnel($user);
    }

    /** Modification, ajout et retrait de colis. */
    public function update(User $user, Tournee $tournee): bool
    {
        return $this->estPersonnel($user);
    }

    public function annuler(User $user, Tournee $tournee): bool
    {
        return $this->estPersonnel($user);
    }

    /** Démarrer, livrer, signaler un échec, terminer : seul le livreur titulaire, pas le personnel. */
    public function executer(User $user, Tournee $tournee): Response|bool
    {
        return $this->estLeLivreurDe($user, $tournee) ? true : Response::denyAsNotFound();
    }

    public function delete(User $user, Tournee $tournee): bool
    {
        return $this->estPersonnel($user);
    }
}