<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Colis;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Http\RedirectResponse;
use App\Services\SuppressionService;

class ColisPolicy
{
    private function estPersonnel(User $user): bool
    {
        return $user->aLeRole(Role::ADMINISTRATEUR, Role::AGENT);
    }

    public function viewAny(User $user): bool
    {
        return $this->estPersonnel($user);
    }

    public function view(User $user, Colis $colis): Response|bool
    {
        if ($this->estPersonnel($user)) {
            return true;
        }

        // Le client ne voit que les colis de ses propres commandes
        if ($user->aLeRole(Role::CLIENT) && $user->client?->id === $colis->commande->client_id) {
            return true;
        }

        return Response::denyAsNotFound();
    }

    public function update(User $user, Colis $colis): bool
    {
        return $this->estPersonnel($user);
    }

    public function avancer(User $user, Colis $colis): bool
    {
        return $this->estPersonnel($user);
    }

    public function annuler(User $user, Colis $colis): bool
    {
        return $this->estPersonnel($user);
    }

    public function delete(User $user, Colis $colis): bool
    {
        return $this->estPersonnel($user);
    }
}