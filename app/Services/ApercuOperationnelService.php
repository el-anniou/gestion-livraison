<?php

namespace App\Services;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\StatutLivreur;
use App\Enums\TourneeStatut;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Tournee;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Ce que le personnel regarde en premier : le flux des commandes, la journée en cours et l'équipe de livreurs.
 * Aucun montant d'argent ici : ces données sont les mêmes pour l'agent et pour l'administrateur.
 */
class ApercuOperationnelService
{
    public function donnees(int $jours): array
    {
        $debut = CarbonImmutable::today()->subDays($jours - 1);

        return [
            'pipeline' => $this->pipeline($debut),
            'aujourdhui' => $this->aujourdhui(),
            'equipe' => $this->equipe(),
        ];
    }

    /** Les commandes de la saisie à la livraison. Les quatre premières étapes comptent les commandes en cours ; « livrées » celles de la période. */
    private function pipeline(CarbonImmutable $debut): array
    {
        $enCours = Commande::query()
            ->whereIn('statut', [
                CommandeStatut::EN_ATTENTE->value,
                CommandeStatut::CONFIRMEE->value,
                CommandeStatut::EN_PREPARATION->value,
                CommandeStatut::EN_LIVRAISON->value,
            ])
            ->selectRaw('statut, count(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        $livrees = Commande::where('statut', CommandeStatut::LIVREE->value)->where('date_commande', '>=', $debut)->count();

        $etape = fn (CommandeStatut $statut, string $libelle, string $detail, int $nombre, string $url) => [
            'statut' => $statut->value,
            'libelle' => $libelle,
            'detail' => $detail,
            'nombre' => $nombre,
            'url' => $url,
        ];

        $courant = fn (CommandeStatut $statut) => (int) ($enCours[$statut->value] ?? 0);

        return [
            $etape(CommandeStatut::EN_ATTENTE, 'À traiter', 'À compléter et confirmer', $courant(CommandeStatut::EN_ATTENTE), route('commandes.index', ['a_traiter' => 1])),
            $etape(CommandeStatut::CONFIRMEE, 'Confirmées', 'Colis à réceptionner', $courant(CommandeStatut::CONFIRMEE), route('commandes.index', ['statut' => CommandeStatut::CONFIRMEE->value])),
            $etape(CommandeStatut::EN_PREPARATION, 'En préparation', 'À l\'agence ou en route', $courant(CommandeStatut::EN_PREPARATION), route('commandes.index', ['statut' => CommandeStatut::EN_PREPARATION->value])),
            $etape(CommandeStatut::EN_LIVRAISON, 'En livraison', 'Chez les livreurs', $courant(CommandeStatut::EN_LIVRAISON), route('commandes.index', ['statut' => CommandeStatut::EN_LIVRAISON->value])),
            $etape(CommandeStatut::LIVREE, 'Livrées', 'Sur la période', $livrees, route('commandes.index', ['statut' => CommandeStatut::LIVREE->value, 'du' => $debut->toDateString()])),
        ];
    }

    /** Les colis des tournées d'aujourd'hui (hors tournées annulées), par situation. */
    private function aujourdhui(): array
    {
        $jour = today()->toDateString();

        $colis = DB::table('tournee_details as d')
            ->join('tournees as t', 't.id', '=', 'd.tournee_id')
            ->join('colis as c', 'c.id', '=', 'd.colis_id')
            ->whereDate('t.date_tournee', $jour)
            ->where('t.statut', '!=', TourneeStatut::ANNULEE->value)
            ->selectRaw('c.statut, count(*) as total')
            ->groupBy('c.statut')
            ->pluck('total', 'c.statut');

        $total = (int) $colis->sum();
        $livres = (int) ($colis[ColisStatut::LIVRE->value] ?? 0);
        $echecs = (int) ($colis[ColisStatut::ECHEC_LIVRAISON->value] ?? 0);
        $enLivraison = (int) ($colis[ColisStatut::EN_LIVRAISON->value] ?? 0);

        return [
            'total' => $total,
            'livres' => $livres,
            'echecs' => $echecs,
            'en_livraison' => $enLivraison,
            'a_venir' => max(0, $total - $livres - $echecs - $enLivraison),
            'tournees' => Tournee::whereDate('date_tournee', $jour)->where('statut', '!=', TourneeStatut::ANNULEE->value)->count(),
        ];
    }

    /** Les livreurs en service, par état. Les comptes inactifs et supprimés n'y figurent pas. */
    private function equipe(): array
    {
        $enTournee = Tournee::where('statut', TourneeStatut::EN_COURS->value)->pluck('reference', 'livreur_id');

        $membres = Livreur::with('user:id,nom,prenom')
            ->whereHas('user', fn ($q) => $q->whereNull('supprime_le'))
            ->where('statut', '!=', StatutLivreur::INACTIF->value)
            ->get()
            ->map(fn (Livreur $livreur) => [
                'id' => $livreur->id,
                'prenom' => $livreur->user->prenom,
                'nom' => $livreur->user->nom,
                'etat' => $enTournee->has($livreur->id)
                    ? 'en_tournee'
                    : ($livreur->statut === StatutLivreur::ACTIF ? 'disponible' : 'indisponible'),
                'tournee' => $enTournee->get($livreur->id),
            ]);

        $ordre = ['en_tournee' => 0, 'disponible' => 1, 'indisponible' => 2];

        return [
            'membres' => $membres->sortBy(fn (array $m) => $ordre[$m['etat']] . $m['nom'] . $m['prenom'])->take(12)->values()->all(),
            'en_tournee' => $membres->where('etat', 'en_tournee')->count(),
            'disponibles' => $membres->where('etat', 'disponible')->count(),
            'indisponibles' => $membres->where('etat', 'indisponible')->count(),
            'total' => $membres->count(),
        ];
    }
}