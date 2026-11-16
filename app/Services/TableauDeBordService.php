<?php

namespace App\Services;

use App\Enums\ColisStatut;
use App\Enums\IssueLivraison;
use App\Enums\PaiementStatut;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Tournee;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Chiffres du tableau de bord du personnel : indicateurs, courbes, répartition, tournées, activité.
 * Les montants d'argent (encaissements, impayés) ne sont calculés que pour l'administrateur ($finances).
 */
class TableauDeBordService
{
    public function donnees(int $jours, bool $finances): array
    {
        $aujourdhui = CarbonImmutable::today();
        $debut = $aujourdhui->subDays($jours - 1);       // début de la période, à 00:00
        $debutPrecedent = $debut->subDays($jours);       // la période de même durée juste avant

        $courbe = $this->courbe($debut, $jours, $finances);

        $commandes = Commande::where('date_commande', '>=', $debut)->count();
        $commandesPrecedentes = Commande::where('date_commande', '>=', $debutPrecedent)->where('date_commande', '<', $debut)->count();

        [$succes, $echecs] = $this->issues($debut);
        [$succesPrecedents] = $this->issues($debutPrecedent, $debut);
        $taux = ($succes + $echecs) > 0 ? (int) round($succes / ($succes + $echecs) * 100) : null;

        $echecsATraiter = Colis::where('statut', ColisStatut::ECHEC_LIVRAISON->value)->count();

        $kpis = [
            [
                'cle' => 'commandes', 'libelle' => 'Commandes', 'detail' => 'sur la période',
                'valeur' => $commandes, 'format' => 'nombre', 'ton' => 'bleu',
                'variation' => $this->variation($commandes, $commandesPrecedentes),
                'serie' => array_column($courbe, 'commandes'),
                'lien' => route('commandes.index'),
            ],
            [
                'cle' => 'livraisons', 'libelle' => 'Colis livrés', 'detail' => 'sur la période',
                'valeur' => $succes, 'format' => 'nombre', 'ton' => 'vert',
                'variation' => $this->variation($succes, $succesPrecedents),
                'serie' => array_column($courbe, 'livraisons'),
                'lien' => route('colis.index', ['onglet' => 'livres']),
            ],
            [
                'cle' => 'taux', 'libelle' => 'Taux de réussite', 'detail' => 'livraisons réussies',
                'valeur' => $taux, 'format' => 'pourcentage', 'ton' => ($taux === null || $taux >= 80) ? 'vert' : 'ambre',
                'variation' => null, 'serie' => null,
                'lien' => route('colis.index', ['onglet' => 'echecs']),
            ],
        ];

        if ($finances) {
            $encaisse = $this->encaisse($debut);
            $impayes = Commande::impayees();

            $kpis[] = [
                'cle' => 'encaisse', 'libelle' => 'Encaissé', 'detail' => 'paiements valides',
                'valeur' => $encaisse, 'format' => 'ariary', 'ton' => 'ambre',
                'variation' => $this->variation($encaisse, $this->encaisse($debutPrecedent, $debut)),
                'serie' => array_column($courbe, 'encaisse'),
                'lien' => route('paiements.index'),
            ];

            $nombreImpayes = Commande::impayees()->count();

            $kpis[] = [
                'cle' => 'impayes', 'libelle' => 'Impayés', 'detail' => $nombreImpayes . ($nombreImpayes > 1 ? ' commandes livrées' : ' commande livrée'),
                'valeur' => (int) $impayes->sum('montant'), 'format' => 'ariary', 'ton' => $nombreImpayes > 0 ? 'ambre' : 'ardoise',
                'variation' => null, 'serie' => null,
                'lien' => route('commandes.index', ['impayees' => 1]),
            ];
        } else {
            $kpis[] = [
                'cle' => 'colis_en_cours', 'libelle' => 'Colis en cours', 'detail' => 'à l\'agence ou en route',
                'valeur' => Colis::whereIn('statut', $this->statutsEnCours())->count(), 'format' => 'nombre', 'ton' => 'bleu',
                'variation' => null, 'serie' => null,
                'lien' => route('colis.index', ['onglet' => 'en_cours']),
            ];
        }

        $kpis[] = [
            'cle' => 'echecs', 'libelle' => 'Échecs à traiter', 'detail' => 'colis à réaffecter',
            'valeur' => $echecsATraiter, 'format' => 'nombre', 'ton' => $echecsATraiter > 0 ? 'rouge' : 'vert',
            'variation' => null, 'serie' => null,
            'lien' => route('colis.index', ['onglet' => 'echecs']),
        ];

        return [
            'periode' => $jours,
            'genere_le' => now()->toIso8601String(),
            'finances' => $finances,
            'kpis' => $kpis,
            'courbe' => $courbe,
            'statuts_colis' => $this->statutsColis($debut),
            'tournees' => $this->tournees($aujourdhui),
            'activite' => $this->activite(),
            'zones' => $this->zones($debut, $finances),
        ];
    }

    /** Une ligne par jour de la période : commandes reçues, colis livrés et (administrateur) argent encaissé. */
    private function courbe(CarbonImmutable $debut, int $jours, bool $finances): array
    {
        $commandes = DB::table('commandes')
            ->where('date_commande', '>=', $debut)
            ->selectRaw('date(date_commande) as jour, count(*) as total')
            ->groupBy('jour')->pluck('total', 'jour');

        $livraisons = DB::table('livraisons')
            ->where('issue', IssueLivraison::SUCCES->value)
            ->where('date_heure', '>=', $debut)
            ->selectRaw('date(date_heure) as jour, count(*) as total')
            ->groupBy('jour')->pluck('total', 'jour');

        $encaisse = $finances
            ? DB::table('paiements')
                ->where('statut', PaiementStatut::PAYE->value)
                ->where('date_paiement', '>=', $debut)
                ->selectRaw('date(date_paiement) as jour, sum(montant) as total')
                ->groupBy('jour')->pluck('total', 'jour')
            : collect();

        $points = [];

        for ($i = 0; $i < $jours; $i++) {
            $jour = $debut->addDays($i)->toDateString();

            $point = [
                'jour' => $jour,
                'commandes' => (int) ($commandes[$jour] ?? 0),
                'livraisons' => (int) ($livraisons[$jour] ?? 0),
            ];

            if ($finances) {
                $point['encaisse'] = (int) ($encaisse[$jour] ?? 0);
            }

            $points[] = $point;
        }

        return $points;
    }

    /** @return array{0: int, 1: int} livraisons réussies et échecs depuis une date (et avant une autre) */
    private function issues(CarbonImmutable $depuis, ?CarbonImmutable $avant = null): array
    {
        $compte = DB::table('livraisons')
            ->where('date_heure', '>=', $depuis)
            ->when($avant, fn ($q) => $q->where('date_heure', '<', $avant))
            ->selectRaw('issue, count(*) as total')
            ->groupBy('issue')->pluck('total', 'issue');

        return [
            (int) ($compte[IssueLivraison::SUCCES->value] ?? 0),
            (int) ($compte[IssueLivraison::ECHEC->value] ?? 0),
        ];
    }

    private function encaisse(CarbonImmutable $depuis, ?CarbonImmutable $avant = null): int
    {
        return (int) DB::table('paiements')
            ->where('statut', PaiementStatut::PAYE->value)
            ->where('date_paiement', '>=', $depuis)
            ->when($avant, fn ($q) => $q->where('date_paiement', '<', $avant))
            ->sum('montant');
    }

    /** Évolution en pourcentage par rapport à la période précédente ; null si elle était vide. */
    private function variation(int|float $actuel, int|float $precedent): ?int
    {
        return $precedent > 0 ? (int) round(($actuel - $precedent) / $precedent * 100) : null;
    }

    /** @return array<int, string> */
    private function statutsEnCours(): array
    {
        return array_map(fn (ColisStatut $s) => $s->value, [
            ColisStatut::CREE,
            ColisStatut::PRIS_EN_CHARGE,
            ColisStatut::EN_TRANSIT,
            ColisStatut::ARRIVE_AGENCE,
            ColisStatut::EN_LIVRAISON,
        ]);
    }

    /** Les colis reçus pendant la période, par statut. */
    private function statutsColis(CarbonImmutable $debut): array
    {
        $compte = DB::table('colis')
            ->where('created_at', '>=', $debut)
            ->selectRaw('statut, count(*) as total')
            ->groupBy('statut')->pluck('total', 'statut');

        return collect(ColisStatut::cases())
            ->map(fn (ColisStatut $statut) => [
                'statut' => $statut->value,
                'libelle' => $statut->label(),
                'nombre' => (int) ($compte[$statut->value] ?? 0),
            ])
            ->all();
    }

    /** Les tournées du jour et celles qui sont en cours, avec leur progression. */
    private function tournees(CarbonImmutable $aujourdhui): array
    {
        return Tournee::query()
            ->with('livreur.user:id,nom,prenom')
            ->withCount([
                'colis',
                'colis as livres_count' => fn ($q) => $q->where('colis.statut', ColisStatut::LIVRE->value),
                'colis as echecs_count' => fn ($q) => $q->where('colis.statut', ColisStatut::ECHEC_LIVRAISON->value),
            ])
            ->where(fn ($q) => $q
                ->whereDate('date_tournee', $aujourdhui->toDateString())
                ->orWhere('statut', TourneeStatut::EN_COURS->value))
            ->where('statut', '!=', TourneeStatut::ANNULEE->value)
            ->orderByRaw("case statut when 'EN_COURS' then 0 when 'PLANIFIEE' then 1 else 2 end")
            ->orderBy('heure_depart')
            ->get()
            ->map(function (Tournee $t) {
                $traites = $t->livres_count + $t->echecs_count;

                return [
                    'id' => $t->id,
                    'reference' => $t->reference,
                    'livreur' => $t->livreur->user->prenom . ' ' . $t->livreur->user->nom,
                    'creneau' => substr($t->heure_depart, 0, 5) . ' – ' . substr($t->heure_fin, 0, 5),
                    'statut' => $t->statut->value,
                    'statut_libelle' => $t->statut->label(),
                    'total' => $t->colis_count,
                    'livres' => $t->livres_count,
                    'echecs' => $t->echecs_count,
                    'restants' => max(0, $t->colis_count - $traites),
                    'progression' => $t->colis_count > 0 ? (int) round($traites / $t->colis_count * 100) : 0,
                    'lien' => route('gestion.tournees.show', $t->id),
                ];
            })
            ->values()
            ->all();
    }

    /** Fil d'activité : changements de statut des colis, nouvelles commandes, paiements. Les plus récents d'abord. */
    private function activite(): array
    {
        $evenements = collect();

        $historique = DB::table('historique_statuts as h')
            ->join('colis as c', 'c.id', '=', 'h.colis_id')
            ->join('commandes as m', 'm.id', '=', 'c.commande_id')
            ->join('users as u', 'u.id', '=', 'h.user_id')
            ->orderByDesc('h.id')
            ->limit(12)
            ->get(['h.created_at', 'h.nouveau_statut', 'c.reference as colis', 'm.id as commande_id', 'u.prenom', 'u.nom']);

        foreach ($historique as $ligne) {
            $statut = ColisStatut::tryFrom($ligne->nouveau_statut)?->label() ?? $ligne->nouveau_statut;

            $evenements->push([
                'type' => 'colis',
                'texte' => "{$ligne->colis} : {$statut}",
                'detail' => "{$ligne->prenom} {$ligne->nom}",
                'lien' => route('commandes.show', $ligne->commande_id),
                'quand' => CarbonImmutable::parse($ligne->created_at),
            ]);
        }

        foreach (Commande::with('client.user:id,nom,prenom')->latest('date_commande')->limit(6)->get() as $commande) {
            $evenements->push([
                'type' => 'commande',
                'texte' => "Nouvelle commande {$commande->reference}",
                'detail' => $commande->client->user->prenom . ' ' . $commande->client->user->nom,
                'lien' => route('commandes.show', $commande->id),
                'quand' => CarbonImmutable::instance($commande->date_commande),
            ]);
        }

        $paiements = Paiement::with('commande:id,reference')
            ->where('statut', '!=', PaiementStatut::ANNULE->value)
            ->latest('date_paiement')
            ->limit(6)
            ->get();

        foreach ($paiements as $paiement) {
            $evenements->push([
                'type' => 'paiement',
                'texte' => 'Paiement de ' . number_format((int) $paiement->montant, 0, ',', ' ') . ' Ar',
                'detail' => $paiement->commande->reference,
                'lien' => route('commandes.show', $paiement->commande_id),
                'quand' => CarbonImmutable::instance($paiement->date_paiement),
            ]);
        }

        return $evenements
            ->sortByDesc('quand')
            ->take(12)
            ->map(fn (array $e) => [...$e, 'quand' => $e['quand']->toIso8601String()])
            ->values()
            ->all();
    }

    /** Les zones qui reçoivent le plus de commandes sur la période. Le montant n'est donné qu'à l'administrateur. */
    private function zones(CarbonImmutable $debut, bool $finances): array
    {
        return DB::table('commandes as m')
            ->join('zones as z', 'z.id', '=', 'm.zone_id')
            ->where('m.date_commande', '>=', $debut)
            ->groupBy('z.id', 'z.nom')
            ->orderByDesc('total')
            ->orderBy('z.nom')
            ->limit(6)
            ->get(['z.nom', DB::raw('count(*) as total'), DB::raw('sum(m.montant) as montant')])
            ->map(fn ($zone) => [
                'nom' => $zone->nom,
                'commandes' => (int) $zone->total,
                'montant' => $finances ? (int) $zone->montant : null,
            ])
            ->all();
    }
}