<?php

namespace App\Http\Controllers;

use App\Enums\ColisStatut;
use App\Http\Requests\ColisRequest;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\HistoriqueStatut;
use App\Services\ChangementStatutService;
use App\Services\CommandeService;
use App\Services\SuppressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ColisController extends Controller
{
    /** Onglets du suivi : chacun regroupe des statuts de colis. */
    private const ONGLETS = [
        'en_cours' => [
            ColisStatut::CREE,
            ColisStatut::PRIS_EN_CHARGE,
            ColisStatut::EN_TRANSIT,
            ColisStatut::ARRIVE_AGENCE,
            ColisStatut::EN_LIVRAISON,
        ],
        'echecs' => [ColisStatut::ECHEC_LIVRAISON],
        'livres' => [ColisStatut::LIVRE],
        'annules' => [ColisStatut::ANNULE],
    ];

    public function __construct(
        private CommandeService $commandes,
        private ChangementStatutService $statuts,
        private SuppressionService $suppressions,
    ) {}

    /** Suivi des colis (lecture seule) : référence, client, téléphone, statut, date. Le personnel uniquement. */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Colis::class);

        $f = $request->validate([
            'reference' => ['nullable', 'string', 'max:30'],
            'client' => ['nullable', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:20'],
            'statut' => ['nullable', Rule::enum(ColisStatut::class)],
            'onglet' => ['nullable', Rule::in(array_keys(self::ONGLETS))],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
        ]);

        $colis = Colis::query()
            ->with(['commande:id,reference,client_id', 'commande.client.user:id,nom,prenom,telephone'])
            ->when($f['onglet'] ?? null, fn ($q, $onglet) => $q->whereIn(
                'statut',
                array_map(fn (ColisStatut $statut) => $statut->value, self::ONGLETS[$onglet])
            ))
            ->when($f['reference'] ?? null, fn ($q, $v) => $q->where('reference', 'like', "%{$v}%"))
            ->when($f['client'] ?? null, fn ($q, $v) => $q->whereHas('commande.client.user', fn ($u) => $u
                ->where('nom', 'like', "%{$v}%")
                ->orWhere('prenom', 'like', "%{$v}%")))
            ->when($f['telephone'] ?? null, fn ($q, $v) => $q->whereHas('commande.client.user', fn ($u) => $u
                ->where('telephone', 'like', "%{$v}%")))
            ->when($f['statut'] ?? null, fn ($q, $v) => $q->where('statut', $v))
            ->when($f['du'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($f['au'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Colis $c) => [
                'id' => $c->id,
                'reference' => $c->reference,
                'description' => $c->description,
                'poids' => $c->poids,
                'commande_id' => $c->commande->id,
                'commande_reference' => $c->commande->reference,
                'client' => $c->commande->client->user->prenom . ' ' . $c->commande->client->user->nom,
                'telephone' => $c->commande->client->user->telephone,
                'date' => $c->created_at->format('d/m/Y'),
                'statut' => $c->statut->value,
                'statut_libelle' => $c->statut->label(),
            ]);

        return Inertia::render('Colis/Index', [
            'colis' => $colis,
            'filtres' => $request->only(['reference', 'client', 'telephone', 'statut', 'onglet', 'du', 'au']),
            'statuts' => ColisStatut::options(),
            'compteurs' => $this->compteurs(),
        ]);
    }

    /** Détail et historique d'un colis, en lecture seule : les actions se font depuis la commande. */
    public function show(Colis $colis): Response
    {
        $this->authorize('view', $colis);

        $colis->load([
            'commande.client.user',
            'historiques' => fn ($q) => $q->with('utilisateur:id,nom,prenom')->orderBy('id'),
        ]);

        return Inertia::render('Colis/Show', [
            'colis' => [
                'id' => $colis->id,
                'reference' => $colis->reference,
                'description' => $colis->description,
                'poids' => $colis->poids,
                'longueur' => $colis->longueur,
                'largeur' => $colis->largeur,
                'hauteur' => $colis->hauteur,
                'valeur_declaree' => $colis->valeur_declaree,
                'fragile' => $colis->fragile,
                'statut' => $colis->statut->value,
                'statut_libelle' => $colis->statut->label(),
            ],
            'commande' => [
                'id' => $colis->commande->id,
                'reference' => $colis->commande->reference,
                'client' => $colis->commande->client->user->prenom . ' ' . $colis->commande->client->user->nom,
                'telephone' => $colis->commande->client->user->telephone,
                'adresse_destination' => $colis->commande->adresse_destination,
            ],
            'historique' => $colis->historiques->map(fn (HistoriqueStatut $h) => [
                'id' => $h->id,
                'date' => $h->created_at->format('d/m/Y H:i'),
                'ancien' => $h->ancien_statut?->label(),
                'nouveau' => $h->nouveau_statut->label(),
                'auteur' => $h->utilisateur->prenom . ' ' . $h->utilisateur->nom,
            ]),
        ]);
    }

    public function create(Commande $commande): Response|RedirectResponse
    {
        $this->authorize('update', $commande);

        if (! $commande->estModifiable()) {
            return redirect()->route('commandes.show', $commande)
                ->with('error', 'Cette commande ne peut plus recevoir de colis : elle est déjà en cours de traitement.');
        }

        return Inertia::render('Colis/Form', [
            'colis' => null,
            'commande' => ['id' => $commande->id, 'reference' => $commande->reference],
        ]);
    }

    public function store(ColisRequest $request, Commande $commande): RedirectResponse
    {
        $this->commandes->ajouterColis($commande, $request->validated(), $request->user());

        return redirect()->route('commandes.show', $commande)->with('success', 'Colis ajouté.');
    }

    public function edit(Colis $colis): Response
    {
        $this->authorize('update', $colis);

        $colis->load('commande');

        return Inertia::render('Colis/Form', [
            'colis' => $colis->only([
                'id', 'description', 'poids', 'longueur', 'largeur', 'hauteur', 'valeur_declaree', 'fragile',
            ]),
            'commande' => ['id' => $colis->commande->id, 'reference' => $colis->commande->reference],
        ]);
    }

    public function update(ColisRequest $request, Colis $colis): RedirectResponse
    {
        $this->commandes->modifierColis($colis, $request->validated());

        // On retourne dans la commande : c'est elle, le point d'entrée du travail
        return redirect()->route('commandes.show', $colis->commande_id)->with('success', 'Colis modifié.');
    }

    /** Fait franchir au colis son étape d'agence suivante (pris en charge, en transit, arrivé à l'agence). */
    public function avancer(Request $request, Colis $colis): RedirectResponse
    {
        $this->authorize('avancer', $colis);

        $colis = $this->statuts->avancer($colis, $request->user());

        return back()->with('success', "{$colis->reference} : {$colis->statut->label()}.");
    }

    public function annuler(Request $request, Colis $colis): RedirectResponse
    {
        $this->authorize('annuler', $colis);

        $this->statuts->annuler($colis, $request->user());

        // Le dernier colis annulé annule la commande : elle est alors supprimée avec ses colis
        if ($this->suppressions->supprimerCommandeAnnulee(Commande::find($colis->commande_id))) {
            return redirect()->route('commandes.index')->with('success', "{$colis->reference} : dernier colis annulé, la commande a été supprimée avec ses colis.");
        }

        return back()->with('success', "{$colis->reference} : colis annulé.");
    }

    public function destroy(Colis $colis): RedirectResponse
    {
        $this->authorize('delete', $colis);

        $commande = $colis->commande;

        $this->suppressions->supprimerColis($colis);

        return redirect()->route('commandes.show', $commande)->with('success', 'Colis supprimé.');
    }

    /** Nombre de colis par onglet, sur l'ensemble des colis (indépendamment des autres filtres). */
    private function compteurs(): array
    {
        $parStatut = Colis::query()
            ->selectRaw('statut, count(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        $compteurs = ['tous' => (int) $parStatut->sum()];

        foreach (self::ONGLETS as $onglet => $statuts) {
            $compteurs[$onglet] = (int) collect($statuts)->sum(fn (ColisStatut $statut) => $parStatut[$statut->value] ?? 0);
        }

        return $compteurs;
    }
}