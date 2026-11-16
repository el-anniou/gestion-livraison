<?php

namespace App\Services;

use App\Enums\CommandeStatut;
use App\Enums\StatutCompte;
use App\Enums\StatutLivreur;
use App\Enums\TourneeStatut;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Tarif;
use App\Models\Tournee;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Suppressions. Les données qui n'ont plus de raison d'être sont supprimées ; celles qui portent une trace
 * (paiements, tentatives de livraison, actions passées d'un compte) sont conservées.
 *
 * Chaque méthode « obstacle… » retourne la raison du refus, ou null si la suppression est possible.
 * L'interface s'en sert pour n'afficher le bouton que lorsque c'est possible ; le serveur recontrôle toujours.
 */
class SuppressionService
{
    public function __construct(
        private MontantCommandeService $montants,
        private CommandeStatutService $statutsCommande,
        private CommandeService $commandes,
        private AffectationService $affectations,
    ) {}

    // ---------- Commande ----------

    public function obstacleCommande(Commande $commande): ?string
    {
        if ($commande->statut !== CommandeStatut::EN_ATTENTE) {
            return 'Seule une commande en attente peut être supprimée : annulez-la plutôt.';
        }

        if ($commande->colis()->exists()) {
            return 'Cette commande contient des colis : supprimez-les d\'abord, ou annulez la commande.';
        }

        if ($commande->paiements()->exists()) {
            return 'Cette commande a un historique de paiement : elle ne peut pas être supprimée.';
        }

        return null;
    }

    public function supprimerCommande(Commande $commande): void
    {
        DB::transaction(function () use ($commande) {
            $commande = Commande::whereKey($commande->id)->lockForUpdate()->firstOrFail();
            $this->exiger($this->obstacleCommande($commande));

            $commande->delete();
        });
    }

    /**
     * Une commande annulée est supprimée avec ses colis et leur historique.
     * Exception : un paiement ou une tentative de livraison en garde la trace, elle reste alors « Annulée ».
     * Retourne vrai si la commande a été supprimée.
     */
    public function supprimerCommandeAnnulee(?Commande $commande): bool
    {
        if ($commande === null) {
            return false;
        }

        return DB::transaction(function () use ($commande) {
            $commande = Commande::whereKey($commande->id)->lockForUpdate()->first();

            if ($commande === null || $commande->statut !== CommandeStatut::ANNULEE) {
                return false;
            }

            $colisIds = $commande->colis()->pluck('id');

            if ($commande->paiements()->exists() || DB::table('livraisons')->whereIn('colis_id', $colisIds)->exists()) {
                return false;
            }

            DB::table('historique_statuts')->whereIn('colis_id', $colisIds)->delete();
            DB::table('tournee_details')->whereIn('colis_id', $colisIds)->delete();
            $commande->colis()->delete();
            $commande->delete();

            return true;
        });
    }

    // ---------- Colis ----------

    public function obstacleColis(Colis $colis): ?string
    {
        $commande = $colis->commande;

        if ($colis->statut !== \App\Enums\ColisStatut::CREE) {
            return 'Seul un colis « Créé » peut être supprimé : un colis déjà pris en charge s\'annule.';
        }

        if (! $commande->estModifiable()) {
            return 'La commande est déjà en cours de traitement : ses colis ne peuvent plus être supprimés.';
        }

        if ($colis->tournees()->exists() || $colis->livraisons()->exists()) {
            return 'Ce colis a déjà figuré dans une tournée : annulez-le plutôt.';
        }

        if ($commande->paiementActif() !== null) {
            return 'La commande a un paiement : annulez-le d\'abord.';
        }

        // Seule la ligne de création doit exister : ainsi, aucune information n'est perdue
        if ($colis->historiques()->count() > 1) {
            return 'Ce colis a déjà un historique de statuts : annulez-le plutôt que de le supprimer.';
        }

        $autresColis = $commande->colis()
            ->where('id', '!=', $colis->id)
            ->where('statut', '!=', \App\Enums\ColisStatut::ANNULE->value)
            ->exists();

        if ($commande->statut === CommandeStatut::CONFIRMEE && ! $autresColis) {
            return 'C\'est le dernier colis d\'une commande confirmée : annulez la commande plutôt que de le supprimer.';
        }

        return null;
    }

    public function supprimerColis(Colis $colis): void
    {
        DB::transaction(function () use ($colis) {
            $colis = Colis::with('commande')->whereKey($colis->id)->lockForUpdate()->firstOrFail();
            $this->exiger($this->obstacleColis($colis));

            $commande = $colis->commande;

            $colis->historiques()->delete();   // la seule ligne : la création du colis
            $colis->delete();

            $this->montants->recalculer($commande);
            $this->statutsCommande->recalculer($commande);
        });
    }

    // ---------- Tournée ----------

    public function obstacleTournee(Tournee $tournee): ?string
    {
        if (! in_array($tournee->statut, [TourneeStatut::PLANIFIEE, TourneeStatut::ANNULEE], true)) {
            return 'Seule une tournée planifiée ou annulée peut être supprimée.';
        }

        if ($tournee->livraisons()->exists()) {
            return 'Cette tournée a des livraisons enregistrées : elle ne peut pas être supprimée.';
        }

        return null;
    }

    public function supprimerTournee(Tournee $tournee): void
    {
        DB::transaction(function () use ($tournee) {
            $tournee = Tournee::whereKey($tournee->id)->lockForUpdate()->firstOrFail();
            $this->exiger($this->obstacleTournee($tournee));

            $tournee->colis()->detach();   // les affectations seulement : les colis ne sont pas touchés
            $tournee->delete();
        });
    }

    // ---------- Tarif, zone ----------

    /** Un tarif n'est référencé par rien : les montants des commandes sont figés. */
    public function supprimerTarif(Tarif $tarif): void
    {
        $tarif->delete();
    }

    public function obstacleZone(Zone $zone): ?string
    {
        return $zone->commandes()->exists()
            ? 'Cette zone a des commandes : désactivez-la plutôt que de la supprimer.'
            : null;
    }

    public function supprimerZone(Zone $zone): void
    {
        DB::transaction(function () use ($zone) {
            $this->exiger($this->obstacleZone($zone));

            $zone->tarifs()->delete();   // ses tarifs propres
            $zone->delete();
        });
    }

    // ---------- Client, livreur : suppression par anonymisation ----------

    public function obstacleClient(Client $client): ?string
    {
        $enLivraison = $client->commandes()->where('statut', CommandeStatut::EN_LIVRAISON->value)->first();

        return $enLivraison
            ? "La commande {$enLivraison->reference} est en cours de livraison : attendez la fin de la livraison."
            : null;
    }

    /**
     * Supprime le compte d'un client : ses commandes non terminées sont annulées (puis supprimées quand rien n'en
     * garde la trace), le compte est anonymisé. Ses commandes livrées restent, attribuées à « Compte supprimé ».
     */
    public function supprimerClient(Client $client, ?User $acteur = null): void
    {
        $acteur ??= auth()->user();

        DB::transaction(function () use ($client, $acteur) {
            $client = Client::with('user')->whereKey($client->id)->lockForUpdate()->firstOrFail();
            $this->exiger($this->obstacleClient($client), 'suppression');

            $enCours = $client->commandes()
                ->whereIn('statut', [
                    CommandeStatut::EN_ATTENTE->value,
                    CommandeStatut::CONFIRMEE->value,
                    CommandeStatut::EN_PREPARATION->value,
                ])
                ->get();

            foreach ($enCours as $commande) {
                $this->clore($commande, $acteur);
            }

            $this->anonymiserCompte($client->user);

            $client->forceFill(['adresse' => 'Adresse supprimée', 'statut' => StatutCompte::INACTIF->value])->save();
        });
    }

    public function obstacleLivreur(Livreur $livreur): ?string
    {
        $enCours = $livreur->tournees()->where('statut', TourneeStatut::EN_COURS->value)->first();

        return $enCours
            ? "La tournée {$enCours->reference} est en cours : attendez qu'elle soit terminée."
            : null;
    }

    /** Supprime le compte d'un livreur : ses tournées planifiées sont annulées, le compte est anonymisé. */
    public function supprimerLivreur(Livreur $livreur): void
    {
        DB::transaction(function () use ($livreur) {
            $livreur = Livreur::with('user')->whereKey($livreur->id)->lockForUpdate()->firstOrFail();
            $this->exiger($this->obstacleLivreur($livreur), 'suppression');

            foreach ($livreur->tournees()->where('statut', TourneeStatut::PLANIFIEE->value)->get() as $tournee) {
                $this->affectations->annulerTournee($tournee);
            }

            $this->anonymiserCompte($livreur->user);

            $livreur->forceFill(['statut' => StatutLivreur::INACTIF->value])->save();
        });
    }

    /**
     * « Suppression » d'un compte : il ne peut plus se connecter, disparaît des listes et ses données personnelles
     * sont effacées. Ses actions passées (commandes saisies, paiements, historique) restent, attribuées à « Compte supprimé ».
     */
    public function anonymiserCompte(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        $user->forceFill([
            'prenom' => 'Compte',
            'nom' => 'supprimé',
            'email' => "supprime-{$user->id}@compte.invalide",
            'telephone' => null,
            'password' => Hash::make(Str::random(40)),
            'remember_token' => null,
            'statut' => StatutCompte::INACTIF->value,
            'supprime_le' => now(),
        ])->save();
    }

    /** Un compte a des traces s'il a déjà créé une commande, une tournée, un paiement ou un changement de statut. */
    public function compteATraces(User $user): bool
    {
        return DB::table('commandes')->where('cree_par', $user->id)->exists()
            || DB::table('tournees')->where('cree_par', $user->id)->exists()
            || DB::table('paiements')->where(fn ($q) => $q->where('saisi_par', $user->id)->orWhere('annule_par', $user->id))->exists()
            || DB::table('historique_statuts')->where('user_id', $user->id)->exists();
    }

    /** Suppression physique d'un compte et de ce qui s'y rattache. Conservée pour les comptes sans aucune trace. */
    public function supprimerCompte(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        $user->delete();
    }

    // ---------- Outils internes ----------

    /**
     * Annule une commande non terminée d'un compte supprimé, puis la supprime si rien n'en garde la trace.
     * Une commande déjà prise en charge (colis en transit ou à l'agence) ne peut pas être annulée : elle reste,
     * attribuée à « Compte supprimé », et l'agence la mène à terme.
     */
    private function clore(Commande $commande, User $acteur): void
    {
        // Une commande vide en attente n'a rien à annuler : on la supprime
        if ($commande->statut === CommandeStatut::EN_ATTENTE && ! $commande->colis()->exists() && ! $commande->paiements()->exists()) {
            $commande->delete();

            return;
        }

        try {
            // Transaction imbriquée : si l'annulation est refusée, la sortie des tournées est annulée aussi
            DB::transaction(function () use ($commande, $acteur) {
                $colisIds = $commande->colis()->pluck('id');

                // Les colis encore dans une tournée planifiée en sortent : sinon leur annulation serait refusée
                $tournees = Tournee::where('statut', TourneeStatut::PLANIFIEE->value)
                    ->whereHas('colis', fn ($q) => $q->whereIn('colis.id', $colisIds))
                    ->get();

                foreach ($tournees as $tournee) {
                    $tournee->colis()->detach($colisIds->all());
                }

                $this->commandes->annuler($commande, $acteur);
            });
        } catch (ValidationException) {
            // Commande déjà prise en charge : elle ne peut pas être annulée, elle reste
            return;
        }

        $this->supprimerCommandeAnnulee($commande->fresh());
    }

    private function exiger(?string $obstacle, string $champ = 'suppression'): void
    {
        if ($obstacle !== null) {
            throw ValidationException::withMessages([$champ => $obstacle]);
        }
    }
}