<?php

namespace App\Http\Controllers;

use App\Enums\StatutLivreur;
use App\Enums\TourneeStatut;
use App\Http\Requests\TourneeRequest;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Tournee;
use App\Models\Zone;
use App\Services\AffectationService;
use App\Services\SuppressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TourneeController extends Controller
{
    public function __construct(
        private AffectationService $service,
        private SuppressionService $suppressions,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Tournee::class);

        $f = $request->validate([
            'livreur' => ['nullable', 'integer', 'exists:livreurs,id'],
            'statut' => ['nullable', Rule::enum(TourneeStatut::class)],
            'zone' => ['nullable', 'integer', 'exists:zones,id'],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
        ]);

        $tournees = Tournee::query()
            ->with('livreur.user:id,nom,prenom,telephone')
            ->withCount('colis')
            ->when($f['livreur'] ?? null, fn ($q, $v) => $q->where('livreur_id', $v))
            ->when($f['statut'] ?? null, fn ($q, $v) => $q->where('statut', $v))
            // Une tournée n'a pas de zone propre : on retient celles qui contiennent un colis de cette zone
            ->when($f['zone'] ?? null, fn ($q, $v) => $q->whereHas('colis.commande', fn ($c) => $c->where('zone_id', $v)))
            ->when($f['du'] ?? null, fn ($q, $v) => $q->whereDate('date_tournee', '>=', $v))
            ->when($f['au'] ?? null, fn ($q, $v) => $q->whereDate('date_tournee', '<=', $v))
            ->orderByDesc('date_tournee')
            ->orderBy('heure_depart')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Tournee $t) => [
                'id' => $t->id,
                'reference' => $t->reference,
                'date' => $t->date_tournee->format('d/m/Y'),
                'creneau' => substr($t->heure_depart, 0, 5) . ' – ' . substr($t->heure_fin, 0, 5),
                'livreur' => $t->livreur->user->prenom . ' ' . $t->livreur->user->nom,
                'colis_count' => $t->colis_count,
                'statut' => $t->statut->value,
                'statut_libelle' => $t->statut->label(),
            ]);

        return Inertia::render('Tournees/Index', [
            'tournees' => $tournees,
            'filtres' => $request->only(['livreur', 'statut', 'zone', 'du', 'au']),
            'statuts' => TourneeStatut::options(),
            'livreurs' => $this->livreurs(),
            'zones' => Zone::orderBy('nom')->get(['id', 'nom']),
            'a_affecter_total' => $this->service->commandesAffectables()->count(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Tournee::class);

        return Inertia::render('Tournees/Form', [
            'tournee' => null,
            'livreurs' => $this->livreurs(actifsSeulement: true),
        ]);
    }

    public function store(TourneeRequest $request): RedirectResponse
    {
        $tournee = $this->service->creerTournee($request->user(), $request->validated());

        return redirect()->route('gestion.tournees.show', $tournee)->with('success', 'Tournée créée.');
    }

    public function show(Request $request, Tournee $tournee): Response
    {
        $this->authorize('view', $tournee);

        $tournee->load(['livreur.user', 'createur:id,nom,prenom']);

        $colis = $tournee->colis()
            ->with(['commande.client.user:id,nom,prenom', 'commande.zone:id,nom'])
            ->orderBy('tournee_details.ordre')
            ->get();

        // La tournée est présentée par commande : tous les colis d'une même commande se suivent
        $commandes = $colis->groupBy('commande_id')->map(function ($groupe) {
            $commande = $groupe->first()->commande;

            return [
                'id' => $commande->id,
                'reference' => $commande->reference,
                'client' => $commande->client->user->prenom . ' ' . $commande->client->user->nom,
                'zone' => $commande->zone->nom,
                'adresse' => $commande->adresse_destination,
                'colis' => $groupe->map(fn (Colis $c) => [
                    'id' => $c->id,
                    'ordre' => $c->pivot->ordre,
                    'reference' => $c->reference,
                    'description' => $c->description,
                    'poids' => $c->poids,
                    'statut' => $c->statut->value,
                    'statut_libelle' => $c->statut->label(),
                ])->values(),
            ];
        })->values();

        $peutGerer = $request->user()->can('update', $tournee) && $tournee->statut === TourneeStatut::PLANIFIEE;

        return Inertia::render('Tournees/Show', [
            'tournee' => [
                'id' => $tournee->id,
                'reference' => $tournee->reference,
                'date' => $tournee->date_tournee->format('d/m/Y'),
                'creneau' => substr($tournee->heure_depart, 0, 5) . ' – ' . substr($tournee->heure_fin, 0, 5),
                'statut' => $tournee->statut->value,
                'statut_libelle' => $tournee->statut->label(),
                'cree_par' => $tournee->createur->prenom . ' ' . $tournee->createur->nom,
                'nombre_colis' => $colis->count(),
                'livreur' => [
                    'id' => $tournee->livreur->id,
                    'nom' => $tournee->livreur->user->prenom . ' ' . $tournee->livreur->user->nom,
                    'telephone' => $tournee->livreur->user->telephone,
                    'statut' => $tournee->livreur->statut->value,
                    'statut_libelle' => $tournee->livreur->statut->label(),
                ],
            ],
            'commandes' => $commandes,
            'droits' => [
                'modifier' => $peutGerer,
                'annuler' => $peutGerer && $request->user()->can('annuler', $tournee),
                // L'ajout de commandes se fait dans l'onglet « Commandes à affecter », tournée présélectionnée
                'ajouter' => $peutGerer,
                'gerer' => $peutGerer,
                'supprimer' => $request->user()->can('delete', $tournee) && $this->suppressions->obstacleTournee($tournee) === null,
            ],
        ]);
    }

    public function edit(Tournee $tournee): Response|RedirectResponse
    {
        $this->authorize('update', $tournee);

        if ($tournee->statut !== TourneeStatut::PLANIFIEE) {
            return redirect()->route('gestion.tournees.show', $tournee)
                ->with('error', 'Seule une tournée planifiée peut être modifiée.');
        }

        return Inertia::render('Tournees/Form', [
            'tournee' => [
                'id' => $tournee->id,
                'reference' => $tournee->reference,
                'livreur_id' => $tournee->livreur_id,
                'date_tournee' => $tournee->date_tournee->format('Y-m-d'),
                'heure_depart' => substr($tournee->heure_depart, 0, 5),
                'heure_fin' => substr($tournee->heure_fin, 0, 5),
            ],
            // Le livreur actuel reste proposé, même s'il n'est plus actif, pour que le formulaire s'affiche
            'livreurs' => $this->livreurs(actifsSeulement: true, inclure: $tournee->livreur_id),
        ]);
    }

    public function update(TourneeRequest $request, Tournee $tournee): RedirectResponse
    {
        $this->service->modifierTournee($tournee, $request->validated());

        return redirect()->route('gestion.tournees.show', $tournee)->with('success', 'Tournée modifiée.');
    }

    public function annuler(Tournee $tournee): RedirectResponse
    {
        $this->authorize('annuler', $tournee);

        $this->service->annulerTournee($tournee);

        return back()->with('success', 'Tournée annulée : ses commandes sont de nouveau disponibles.');
    }

    public function destroy(Tournee $tournee): RedirectResponse
    {
        $this->authorize('delete', $tournee);

        $this->suppressions->supprimerTournee($tournee);

        return redirect()->route('gestion.tournees.index')->with('success', 'Tournée supprimée.');
    }

    /** Retire une commande entière de la tournée. */
    public function retirer(Tournee $tournee, Commande $commande): RedirectResponse
    {
        $this->authorize('update', $tournee);

        $this->service->retirerCommande($tournee, $commande);

        return back()->with('success', "{$commande->reference} retirée de la tournée.");
    }

    /** Livreurs proposés dans un menu : tous, ou seulement les actifs (plus éventuellement un livreur à conserver). */
    private function livreurs(bool $actifsSeulement = false, ?int $inclure = null): array
    {
        return Livreur::with('user:id,nom,prenom')
            ->when($actifsSeulement, fn ($q) => $q->where(fn ($w) => $w
                ->where('statut', StatutLivreur::ACTIF->value)
                ->when($inclure, fn ($w, $id) => $w->orWhere('id', $id))))
            ->get()
            ->map(fn (Livreur $l) => ['id' => $l->id, 'libelle' => $l->user->prenom . ' ' . $l->user->nom . ' · ' . $l->statut->label()])
            ->sortBy('libelle')
            ->values()
            ->all();
    }
}