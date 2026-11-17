<?php

namespace App\Services;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\IssueLivraison;
use App\Enums\PaiementStatut;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livraison;
use App\Models\Tournee;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Actions du livreur sur une tournée : démarrer, livrer, signaler un échec, terminer. */
class LivraisonService
{
    public function __construct(private ChangementStatutService $statuts) {}

    /**
     * Démarre la tournée : elle passe « en cours » et tous ses colis passent « en livraison ».
     * Possible dès que la tournée est planifiée et contient des colis, sans condition de date.
     */
    public function demarrer(Tournee $tournee, User $auteur): Tournee
    {
        return DB::transaction(function () use ($tournee, $auteur) {
            $tournee = Tournee::whereKey($tournee->id)->lockForUpdate()->firstOrFail();

            if ($tournee->statut !== TourneeStatut::PLANIFIEE) {
                $this->refuser('tournee', 'Cette tournée n\'est pas planifiée : elle ne peut pas être démarrée.');
            }

            // Un livreur n'a qu'une seule tournée en cours à la fois
            $enCours = Tournee::where('livreur_id', $tournee->livreur_id)
                ->where('statut', TourneeStatut::EN_COURS->value)
                ->where('id', '!=', $tournee->id)
                ->first();

            if ($enCours) {
                $this->refuser('tournee', "Vous avez déjà la tournée {$enCours->reference} en cours : terminez-la d'abord.");
            }

            $colis = $tournee->colis()->get();

            if ($colis->isEmpty()) {
                $this->refuser('tournee', 'Cette tournée ne contient aucun colis.');
            }

            foreach ($colis as $unColis) {
                if (! $unColis->statut->estAffectable()) {
                    $this->refuser('tournee', "{$unColis->reference} est « {$unColis->statut->label()} » : contactez l'agence avant de partir.");
                }
            }

            foreach ($colis as $unColis) {
                $this->statuts->changer($unColis, ColisStatut::EN_LIVRAISON, $auteur);
            }

            $tournee->statut = TourneeStatut::EN_COURS;
            $tournee->save();

            return $tournee;
        });
    }

    public function livrer(Tournee $tournee, Colis $colis, User $auteur, array $donnees): Livraison
    {
        return DB::transaction(function () use ($tournee, $colis, $auteur, $donnees) {
            $this->verifierColisATraiter($tournee, $colis);

            $livraison = Livraison::create([
                'colis_id' => $colis->id,
                'tournee_id' => $tournee->id,
                'issue' => IssueLivraison::SUCCES,
                'date_heure' => now(),   // heure du serveur : le livreur ne la saisit pas
                'nom_receptionnaire' => $donnees['nom_receptionnaire'],
                'commentaire' => $donnees['commentaire'] ?? null,
                'latitude' => $donnees['latitude'] ?? null,
                'longitude' => $donnees['longitude'] ?? null,
            ]);

            $this->statuts->changer($colis, ColisStatut::LIVRE, $auteur);

            return $livraison;
        });
    }

    public function signalerEchec(Tournee $tournee, Colis $colis, User $auteur, array $donnees): Livraison
    {
        return DB::transaction(function () use ($tournee, $colis, $auteur, $donnees) {
            $this->verifierColisATraiter($tournee, $colis);

            $livraison = Livraison::create([
                'colis_id' => $colis->id,
                'tournee_id' => $tournee->id,
                'issue' => IssueLivraison::ECHEC,
                'date_heure' => now(),
                'motif_echec' => $donnees['motif_echec'],
                'commentaire' => $donnees['commentaire'] ?? null,
                'latitude' => $donnees['latitude'] ?? null,
                'longitude' => $donnees['longitude'] ?? null,
            ]);

            $this->statuts->changer($colis, ColisStatut::ECHEC_LIVRAISON, $auteur);

            return $livraison;
        });
    }

    /**
     * La tournée ne se termine que lorsque tous ses colis sont traités (livrés ou en échec)
     * et que le livreur a encaissé les commandes qu'il a entièrement livrées.
     */
    public function terminer(Tournee $tournee): Tournee
    {
        return DB::transaction(function () use ($tournee) {
            $tournee = Tournee::whereKey($tournee->id)->lockForUpdate()->firstOrFail();

            if ($tournee->statut !== TourneeStatut::EN_COURS) {
                $this->refuser('tournee', 'Seule une tournée en cours peut être terminée.');
            }

            $restants = $tournee->colis()->where('colis.statut', ColisStatut::EN_LIVRAISON->value)->count();

            if ($restants > 0) {
                $this->refuser('tournee', "Il reste {$restants} colis à livrer ou à signaler en échec.");
            }

            $aEncaisser = $this->commandesAEncaisser($tournee);

            if ($aEncaisser->isNotEmpty()) {
                $liste = $aEncaisser->pluck('reference')->implode(', ');

                $this->refuser('tournee', "Encaissez d'abord le paiement des commandes livrées : {$liste}.");
            }

            $tournee->statut = TourneeStatut::TERMINEE;
            $tournee->save();

            return $tournee;
        });
    }

    /**
     * Les commandes de la tournée entièrement livrées, de montant positif, sans paiement non annulé,
     * et dont ce livreur a livré au moins un colis : il doit les encaisser avant de terminer.
     * Une commande partiellement livrée (colis en échec) n'est pas concernée : elle n'est pas « livrée ».
     *
     * @return Collection<int, Commande>
     */
    public function commandesAEncaisser(Tournee $tournee): Collection
    {
        $livreur = $tournee->livreur;

        return Commande::query()
            ->whereIn('id', $tournee->colis()->pluck('colis.commande_id')->unique())
            ->where('statut', CommandeStatut::LIVREE->value)
            ->where('montant', '>', 0)
            ->whereDoesntHave('paiements', fn ($q) => $q->where('statut', '!=', PaiementStatut::ANNULE->value))
            ->orderBy('id')
            ->get()
            ->filter(fn (Commande $commande) => $commande->aEteLivreePar($livreur))
            ->values();
    }

    /** Le colis doit appartenir à la tournée, qui doit être en cours, et être encore à livrer. */
    private function verifierColisATraiter(Tournee $tournee, Colis $colis): void
    {
        $tournee->refresh();
        $colis->refresh();

        if ($tournee->statut !== TourneeStatut::EN_COURS) {
            $this->refuser('tournee', 'Cette tournée n\'est pas en cours : démarrez-la d\'abord.');
        }

        if (! $tournee->colis()->whereKey($colis->id)->exists()) {
            $this->refuser('colis', "{$colis->reference} ne fait pas partie de cette tournée.");
        }

        if ($colis->statut !== ColisStatut::EN_LIVRAISON) {
            $this->refuser('colis', "{$colis->reference} est déjà traité (« {$colis->statut->label()} »).");
        }
    }

    private function refuser(string $champ, string $message): never
    {
        throw ValidationException::withMessages([$champ => $message]);
    }
}