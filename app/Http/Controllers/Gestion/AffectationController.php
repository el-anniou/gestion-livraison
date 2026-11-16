<?php

namespace App\Http\Controllers\Gestion;

use App\Enums\StatutLivreur;
use App\Enums\TourneeStatut;
use App\Http\Controllers\Controller;
use App\Http\Requests\AffectationRequest;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Tournee;
use App\Models\Zone;
use App\Services\AffectationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Affectation des commandes : l'unique endroit où l'on ajoute des commandes à une tournée,
 * existante ou nouvelle. La fiche d'une tournée y renvoie avec la tournée présélectionnée.
 */
class AffectationController extends Controller
{
    public function __construct(private AffectationService $service) {}

    public function index(Request $request): Response
    {
        $this->authorize('create', Tournee::class);

        $zone = $request->integer('zone') ?: null;

        $commandes = $this->service->commandesAffectables($zone);

        // Le total de l'onglet ne dépend pas du filtre de zone
        $total = $zone ? $this->service->commandesAffectables()->count() : $commandes->count();

        // Tournées qui peuvent encore recevoir des commandes : planifiées, à venir, avec un livreur actif
        $tournees = Tournee::query()
            ->with('livreur.user:id,nom,prenom')
            ->withCount('colis')
            ->where('statut', TourneeStatut::PLANIFIEE->value)
            ->whereDate('date_tournee', '>=', now()->toDateString())
            ->whereHas('livreur', fn ($q) => $q->where('statut', StatutLivreur::ACTIF->value))
            ->orderBy('date_tournee')
            ->orderBy('heure_depart')
            ->get()
            ->map(fn (Tournee $t) => [
                'id' => $t->id,
                'libelle' => $t->reference . ' · ' . $t->date_tournee->format('d/m/Y') . ' · '
                    . substr($t->heure_depart, 0, 5) . '–' . substr($t->heure_fin, 0, 5) . ' · '
                    . $t->livreur->user->prenom . ' ' . $t->livreur->user->nom . ' (' . $t->colis_count . ' colis)',
            ])
            ->values();

        // Venant de la fiche d'une tournée : elle est présélectionnée, si elle peut encore recevoir des commandes
        $preselection = $request->integer('tournee') ?: null;

        if ($preselection && ! $tournees->contains('id', $preselection)) {
            $preselection = null;
        }

        $livreurs = Livreur::with('user:id,nom,prenom')
            ->where('statut', StatutLivreur::ACTIF->value)
            ->get()
            ->map(fn (Livreur $l) => ['id' => $l->id, 'libelle' => $l->user->prenom . ' ' . $l->user->nom])
            ->sortBy('libelle')
            ->values();

        return Inertia::render('Gestion/Affectation/Index', [
            'commandes' => $commandes->map(fn (Commande $c) => $this->service->resumeCommande($c))->values(),
            'tournees' => $tournees,
            'livreurs' => $livreurs,
            'zones' => Zone::orderBy('nom')->get(['id', 'nom']),
            'filtres' => ['zone' => $zone],
            'a_affecter_total' => $total,
            'tournee_preselection' => $preselection,
        ]);
    }

    public function store(AffectationRequest $request): RedirectResponse
    {
        $donnees = $request->validated();

        if ($donnees['mode'] === 'existante') {
            $tournee = Tournee::findOrFail($donnees['tournee_id']);
            $this->authorize('update', $tournee);

            $this->service->affecterCommandes($tournee, $donnees['commandes']);
        } else {
            $tournee = $this->service->creerEtAffecter(
                $request->user(),
                Arr::only($donnees, ['livreur_id', 'date_tournee', 'heure_depart', 'heure_fin']),
                $donnees['commandes']
            );
        }

        return redirect()->route('gestion.tournees.show', $tournee)
            ->with('success', count($donnees['commandes']) . ' commande(s) affectée(s) à ' . $tournee->reference . '.');
    }
}