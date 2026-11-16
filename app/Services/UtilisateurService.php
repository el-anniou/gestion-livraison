<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Comptes du personnel (agents et administrateurs), gérés par l'administrateur.
 * Règles : au moins un administrateur actif (U4), jamais d'action sur soi-même (U5),
 * suppression seulement sans trace d'activité (U8, avec SuppressionService::compteATraces).
 */
class UtilisateurService
{
    public function __construct(private SuppressionService $suppressions) {}

    // ---------- Création et modification ----------

    public function creer(array $donnees): User
    {
        $user = new User();

        // forceFill : on choisit explicitement chaque champ, rôle et statut ne viennent jamais d'un simple « fill »
        $user->forceFill([
            'nom' => $donnees['nom'],
            'prenom' => $donnees['prenom'],
            'email' => $donnees['email'],
            'telephone' => $donnees['telephone'] ?? null,
            'role' => Role::from($donnees['role'])->value,
            'statut' => StatutCompte::ACTIF->value,
            'password' => Hash::make($donnees['password']),
            // Le compte est créé par l'administrateur : l'adresse est considérée comme vérifiée
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    public function modifier(User $cible, array $donnees, User $acteur): User
    {
        return DB::transaction(function () use ($cible, $donnees, $acteur) {
            $this->verrouillerAdministrateurs();
            $cible = User::findOrFail($cible->id);

            $nouveauRole = Role::from($donnees['role']);

            if ($nouveauRole !== $this->roleDe($cible)) {
                $this->exiger($this->obstacleRole($cible, $nouveauRole, $acteur), 'role');
            }

            $cible->forceFill([
                'nom' => $donnees['nom'],
                'prenom' => $donnees['prenom'],
                'email' => $donnees['email'],
                'telephone' => $donnees['telephone'] ?? null,
                'role' => $nouveauRole->value,
            ]);

            // Mot de passe laissé vide : on garde l'ancien
            if (! empty($donnees['password'])) {
                $cible->password = Hash::make($donnees['password']);
            }

            $cible->save();

            return $cible;
        });
    }

    // ---------- Statut ----------

    public function changerStatut(User $cible, StatutCompte $nouveau, User $acteur): void
    {
        DB::transaction(function () use ($cible, $nouveau, $acteur) {
            $this->verrouillerAdministrateurs();
            $cible = User::findOrFail($cible->id);

            $this->exiger($this->obstacleStatut($cible, $nouveau, $acteur), 'statut');

            $cible->forceFill(['statut' => $nouveau->value])->save();

            // U7 : un compte désactivé perd ses sessions ouvertes
            if ($nouveau === StatutCompte::INACTIF) {
                DB::table('sessions')->where('user_id', $cible->id)->delete();
            }
        });
    }

    // ---------- Suppression ----------

    public function supprimer(User $cible, User $acteur): void
    {
        DB::transaction(function () use ($cible, $acteur) {
            $this->verrouillerAdministrateurs();
            $cible = User::findOrFail($cible->id);

            $this->exiger($this->obstacleSuppression($cible, $acteur), 'suppression');

            // Le compte est anonymisé : ses actions passées (commandes saisies, paiements, historique) restent attribuées à « Compte supprimé »
            $this->suppressions->anonymiserCompte($cible);
        });
    }

    // ---------- Règles : chaque méthode retourne la raison du refus, ou null si c'est possible ----------

    public function obstacleStatut(User $cible, StatutCompte $nouveau, User $acteur): ?string
    {
        if (! $this->estPersonnel($cible)) {
            return 'Ce compte n\'est pas un compte du personnel.';
        }

        if ($cible->is($acteur)) {
            return 'Vous ne pouvez pas modifier le statut de votre propre compte.';
        }

        if ($nouveau === StatutCompte::INACTIF && $this->estAdministrateurActif($cible) && $this->autresAdministrateursActifs($cible) === 0) {
            return 'C\'est le dernier administrateur actif : il en faut au moins un.';
        }

        return null;
    }

    public function obstacleRole(User $cible, Role $nouveau, User $acteur): ?string
    {
        if (! $this->estPersonnel($cible)) {
            return 'Ce compte n\'est pas un compte du personnel.';
        }

        if ($cible->is($acteur)) {
            return 'Vous ne pouvez pas modifier votre propre rôle.';
        }

        if ($nouveau !== Role::ADMINISTRATEUR && $this->estAdministrateurActif($cible) && $this->autresAdministrateursActifs($cible) === 0) {
            return 'C\'est le dernier administrateur actif : il ne peut pas devenir agent.';
        }

        return null;
    }

    public function obstacleSuppression(User $cible, User $acteur): ?string
    {
        if (! $this->estPersonnel($cible)) {
            return 'Ce compte n\'est pas un compte du personnel.';
        }

        if ($cible->is($acteur)) {
            return 'Vous ne pouvez pas supprimer votre propre compte.';
        }

        if ($this->estAdministrateurActif($cible) && $this->autresAdministrateursActifs($cible) === 0) {
            return 'C\'est le dernier administrateur actif : il ne peut pas être supprimé.';
        }


        return null;
    }

    public function estPersonnel(User $user): bool
    {
        return $user->aLeRole(Role::ADMINISTRATEUR, Role::AGENT);
    }

    // ---------- Outils internes ----------

    private function estAdministrateurActif(User $user): bool
    {
        return $user->aLeRole(Role::ADMINISTRATEUR) && $this->statutDe($user) === StatutCompte::ACTIF->value;
    }

    private function autresAdministrateursActifs(User $cible): int
    {
        return User::where('role', Role::ADMINISTRATEUR->value)
            ->where('statut', StatutCompte::ACTIF->value)
            ->where('id', '!=', $cible->id)
            ->count();
    }

    /** Sérialise les changements : deux administrateurs ne peuvent pas se désactiver l'un l'autre en même temps. */
    private function verrouillerAdministrateurs(): void
    {
        User::where('role', Role::ADMINISTRATEUR->value)->lockForUpdate()->pluck('id');
    }

    private function roleDe(User $user): Role
    {
        return $user->role instanceof Role ? $user->role : Role::from($user->role);
    }

    private function statutDe(User $user): string
    {
        return $user->statut instanceof \BackedEnum ? $user->statut->value : (string) $user->statut;
    }

    private function exiger(?string $obstacle, string $champ): void
    {
        if ($obstacle !== null) {
            throw ValidationException::withMessages([$champ => $obstacle]);
        }
    }
}