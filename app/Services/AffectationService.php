<?php

namespace App\Services;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Tournee;
use App\Models\TourneeDetail;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Règles d'affectation : RM02 (livreur actif), RM03 (tournée valide), RM04 (pas de doublon),
 * RM09 (commande annulée), RM10 (pas de tournées actives qui se chevauchent).
 *
 * L'unité d'affectation est la COMMANDE : tous ses colis à livrer partent ensemble dans la même tournée,
 * pour que le client n'attende qu'une seule livraison.
 * Toute évolution de ces règles (limite de colis, zone, pénalité...) se fait dans ce fichier.
 */
class AffectationService
{
    private const CHAMPS = ['livreur_id', 'date_tournee', 'heure_depart', 'heure_fin'];

    public function creerTournee(User $auteur, array $donnees): Tournee
    {
        return DB::transaction(function () use ($auteur, $donnees) {
            // Le verrou sur le livreur empêche deux agents de créer au même instant deux tournées qui se chevauchent
            $livreur = $this->livreurVerrouille((int) $donnees['livreur_id']);

            $this->verifierLivreur($livreur);
            $this->verifierCreneau($livreur->id, $donnees['date_tournee'], $donnees['heure_depart'], $donnees['heure_fin']);

            $tournee = new Tournee(Arr::only($donnees, self::CHAMPS));
            $tournee->cree_par = $auteur->id;
            $tournee->statut = TourneeStatut::PLANIFIEE;
            $tournee->save();

            return $tournee;
        });
    }

    public function modifierTournee(Tournee $tournee, array $donnees): Tournee
    {
        $this->exigerPlanifiee($tournee, 'Seule une tournée planifiée peut être modifiée.');

        return DB::transaction(function () use ($tournee, $donnees) {
            $livreur = $this->livreurVerrouille((int) $donnees['livreur_id']);

            $this->verifierLivreur($livreur);
            $this->verifierCreneau($livreur->id, $donnees['date_tournee'], $donnees['heure_depart'], $donnees['heure_fin'], $tournee->id);

            $tournee->fill(Arr::only($donnees, self::CHAMPS))->save();

            return $tournee;
        });
    }

    public function annulerTournee(Tournee $tournee): Tournee
    {
        $this->exigerPlanifiee($tournee, 'Seule une tournée planifiée peut être annulée.');

        // Les colis gardent leur statut : ils redeviennent simplement libres pour une autre tournée
        $tournee->statut = TourneeStatut::ANNULEE;
        $tournee->save();

        return $tournee;
    }

    /** Ajoute plusieurs commandes entières à une tournée : toutes ou aucune. */
    public function affecterCommandes(Tournee $tournee, array $commandeIds): void
    {
        DB::transaction(function () use ($tournee, $commandeIds) {
            // On relit l'état réel de la tournée et du livreur avant de décider
            $tournee = Tournee::whereKey($tournee->id)->lockForUpdate()->firstOrFail();
            $this->exigerPlanifiee($tournee, 'Cette tournée n\'accepte plus de commandes : elle n\'est plus planifiée.'); // RM03

            $this->verifierLivreur($this->livreurVerrouille($tournee->livreur_id)); // RM02

            $commandeIds = array_values(array_unique($commandeIds));
            $commandes = Commande::whereIn('id', $commandeIds)->orderBy('id')->lockForUpdate()->get();

            if ($commandes->count() !== count($commandeIds)) {
                throw ValidationException::withMessages(['commandes' => 'Une des commandes demandées est introuvable.']);
            }

            // Les colis sont verrouillés aussi : leur statut ne peut pas changer pendant la vérification
            $colisParCommande = Colis::whereIn('commande_id', $commandeIds)->orderBy('id')->lockForUpdate()->get()->groupBy('commande_id');

            $aAttacher = [];

            foreach ($commandes as $commande) {
                $aAttacher[] = $this->verifierCommande($commande, $colisParCommande->get($commande->id, collect()), $tournee);
            }

            $ordre = (int) TourneeDetail::where('tournee_id', $tournee->id)->max('ordre');

            // Les colis d'une même commande se suivent dans la tournée
            foreach ($aAttacher as $colisDeLaCommande) {
                foreach ($colisDeLaCommande as $colis) {
                    $tournee->colis()->attach($colis->id, ['ordre' => ++$ordre]);
                }
            }
        });
    }

    /** Retire d'une tournée planifiée une commande entière, jamais un colis seul. */
    public function retirerCommande(Tournee $tournee, Commande $commande): void
    {
        $this->exigerPlanifiee($tournee, 'On ne peut retirer une commande que d\'une tournée planifiée.');

        $colisIds = $tournee->colis()->where('colis.commande_id', $commande->id)->pluck('colis.id')->all();

        if ($colisIds === []) {
            throw ValidationException::withMessages(['commandes' => "{$commande->reference} ne figure pas dans cette tournée."]);
        }

        $tournee->colis()->detach($colisIds);
    }

    /**
     * Commandes que l'on peut proposer pour une tournée : mêmes critères que verifierCommande().
     *
     * @return Collection<int, Commande>
     */
    public function commandesAffectables(?int $zoneId = null): Collection
    {
        $statutsCommande = array_map(
            fn (CommandeStatut $statut) => $statut->value,
            [CommandeStatut::CONFIRMEE, CommandeStatut::EN_PREPARATION, CommandeStatut::EN_LIVRAISON]
        );

        $dejaTermines = [ColisStatut::ANNULE->value, ColisStatut::LIVRE->value];
        $prets = [...$dejaTermines, ColisStatut::ARRIVE_AGENCE->value, ColisStatut::ECHEC_LIVRAISON->value];

        return Commande::query()
            ->with(['client.user:id,nom,prenom', 'zone:id,nom', 'colis'])
            ->whereIn('statut', $statutsCommande)
            ->when($zoneId, fn ($q, $zone) => $q->where('zone_id', $zone))
            // Au moins un colis à livrer (une commande sans colis n'est jamais proposée)
            ->whereHas('colis', fn ($q) => $q->whereNotIn('statut', $dejaTermines))
            // Aucun colis à livrer qui ne soit pas déjà à l'agence ou en échec : la commande part en une fois
            ->whereDoesntHave('colis', fn ($q) => $q->whereNotIn('statut', $prets))
            // Aucun colis dans une tournée active (y compris celle que l'on prépare)
            ->whereDoesntHave('colis.tournees', fn ($q) => $q->actives())
            ->orderBy('id')
            ->limit(100)
            ->get();
    }

        /** Crée la tournée et y affecte les commandes en une seule opération : si une commande est refusée, rien n'est créé. */
    public function creerEtAffecter(User $auteur, array $donneesTournee, array $commandeIds): Tournee
    {
        return DB::transaction(function () use ($auteur, $donneesTournee, $commandeIds) {
            $tournee = $this->creerTournee($auteur, $donneesTournee);

            $this->affecterCommandes($tournee, $commandeIds);

            return $tournee;
        });
    }

    /** Résumé d'une commande affectable, tel que l'affichent les écrans d'affectation. */
    public function resumeCommande(Commande $commande): array
    {
        $aLivrer = $commande->colis->reject(fn (Colis $c) => in_array($c->statut, [ColisStatut::ANNULE, ColisStatut::LIVRE], true));

        return [
            'id' => $commande->id,
            'reference' => $commande->reference,
            'client' => $commande->client->user->prenom . ' ' . $commande->client->user->nom,
            'zone' => $commande->zone->nom,
            'adresse' => $commande->adresse_destination,
            'statut' => $commande->statut->value,
            'statut_libelle' => $commande->statut->label(),
            'nb_colis' => $aLivrer->count(),
            'poids' => (float) $aLivrer->sum('poids'),
        ];
    }

    private function livreurVerrouille(int $livreurId): Livreur
    {
        return Livreur::whereKey($livreurId)->lockForUpdate()->firstOrFail();
    }

    /** RM02 : seul un livreur actif peut recevoir une tournée ou une commande. */
    private function verifierLivreur(Livreur $livreur): void
    {
        if (! $livreur->statut->peutRecevoirAffectation()) {
            $etat = mb_strtolower($livreur->statut->label());

            throw ValidationException::withMessages([
                'livreur_id' => "Ce livreur est {$etat} : il ne peut pas recevoir de nouvelle tournée ni de nouvelle commande.",
            ]);
        }
    }

    /** RM10 : pas de tournées actives qui se chevauchent pour un même livreur. */
    private function verifierCreneau(int $livreurId, string $date, string $debut, string $fin, ?int $ignorer = null): void
    {
        $conflit = Tournee::query()
            ->actives()
            ->chevauchant($livreurId, $date, $debut, $fin)
            ->when($ignorer, fn ($q, $id) => $q->where('id', '!=', $ignorer))
            ->first();

        if ($conflit) {
            $creneau = substr($conflit->heure_depart, 0, 5) . ' à ' . substr($conflit->heure_fin, 0, 5);

            throw ValidationException::withMessages([
                'heure_depart' => "Ce livreur a déjà la tournée {$conflit->reference} de {$creneau} ce jour-là : les créneaux se chevauchent.",
            ]);
        }
    }

    /** RM03 : on ne modifie une tournée et son contenu que tant qu'elle est planifiée. */
    private function exigerPlanifiee(Tournee $tournee, string $message): void
    {
        if (! $tournee->statut->accepteDesColis()) {
            throw ValidationException::withMessages(['tournee' => $message]);
        }
    }

    /**
     * RM09, RM04 et règles d'éligibilité d'une commande.
     * Retourne les colis à attacher : tous les colis à livrer de la commande, jamais une partie.
     *
     * @param  \Illuminate\Support\Collection<int, Colis>  $colis  colis de la commande
     * @return \Illuminate\Support\Collection<int, Colis>
     */
    private function verifierCommande(Commande $commande, $colis, Tournee $tournee)
    {
        $refus = fn (string $motif) => throw ValidationException::withMessages(['commandes' => "{$commande->reference} : {$motif}"]);

        // RM09 : une commande annulée ne peut pas être affectée
        if ($commande->statut === CommandeStatut::ANNULEE) {
            $refus('la commande est annulée.');
        }

        if (! $commande->statut->permetAffectation()) {
            $refus('la commande n\'est pas confirmée, ou est déjà terminée.');
        }

        // Colis à livrer : ni annulés, ni déjà livrés
        $aLivrer = $colis->reject(fn (Colis $c) => in_array($c->statut, [ColisStatut::ANNULE, ColisStatut::LIVRE], true))->values();

        if ($aLivrer->isEmpty()) {
            $refus('aucun colis à livrer (commande sans colis, ou colis tous annulés ou déjà livrés).');
        }

        // RM04 : pas deux fois la même commande dans la même tournée
        if ($tournee->colis()->whereIn('colis.id', $aLivrer->pluck('id'))->exists()) {
            $refus('cette commande figure déjà dans cette tournée.');
        }

        // Tous les colis doivent être arrivés à l'agence : la commande part en une seule livraison
        $pasPrets = $aLivrer->reject(fn (Colis $c) => $c->statut->estAffectable());

        if ($pasPrets->isNotEmpty()) {
            $attente = $pasPrets->map(fn (Colis $c) => "{$c->reference} ({$c->statut->label()})")->implode(', ');

            $refus("tous les colis doivent être à l'agence pour partir ensemble ; en attente : {$attente}.");
        }

        // Une commande n'est que dans une seule tournée active à la fois
        $autre = Tournee::query()->actives()->where('id', '!=', $tournee->id)
            ->whereHas('colis', fn ($q) => $q->whereIn('colis.id', $aLivrer->pluck('id')))
            ->first();

        if ($autre) {
            $refus("cette commande est déjà dans la tournée active {$autre->reference}.");
        }

        return $aLivrer;
    }
}