<?php

namespace App\Http\Controllers\Gestion;

use App\Enums\StatutCompte;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gestion\ClientRequest;
use App\Models\Client;
use App\Models\Commande;
use App\Services\CompteService;
use App\Services\SuppressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function __construct(
        private CompteService $comptes,
        private SuppressionService $suppressions,
    ) {}

    public function index(Request $request): Response
    {
        $recherche = $request->string('q')->trim()->toString();
        $statut = $request->string('statut')->toString();

        $clients = Client::query()
            ->with('user')
            ->whereHas('user', fn ($u) => $u->whereNull('supprime_le'))
            ->withCount('commandes')
            ->when($recherche !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where(fn ($w) => $w
                ->where('nom', 'like', "%{$recherche}%")
                ->orWhere('prenom', 'like', "%{$recherche}%")
                ->orWhere('email', 'like', "%{$recherche}%")
                ->orWhere('telephone', 'like', "%{$recherche}%"))))
            ->when(StatutCompte::tryFrom($statut), fn ($q, $s) => $q->where('statut', $s->value))
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Client $client) => [
                ...$this->presenter($client),
                'commandes_count' => $client->commandes_count,
                'raison_suppression' => $this->suppressions->obstacleClient($client),
            ]);

        return Inertia::render('Gestion/Clients/Index', [
            'clients' => $clients,
            'filtres' => ['q' => $recherche, 'statut' => $statut],
            'statuts' => StatutCompte::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Gestion/Clients/Form', [
            'client' => null,
            'statuts' => StatutCompte::options(),
        ]);
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        $client = $this->comptes->creerClient($request->validated());

        return redirect()->route('gestion.clients.show', $client)->with('success', 'Client créé.');
    }

    public function show(Client $client): Response
    {
        $client->load('user');

        // Historique des commandes du client
        $commandes = $client->commandes()
            ->with('zone:id,nom')
            ->withCount('colis')
            ->latest('date_commande')
            ->paginate(10)
            ->through(fn (Commande $commande) => [
                'id' => $commande->id,
                'reference' => $commande->reference,
                'date' => $commande->date_commande->format('d/m/Y H:i'),
                'zone' => $commande->zone->nom,
                'colis_count' => $commande->colis_count,
                'montant' => $commande->montant,
                'statut' => $commande->statut->label(),
            ]);

        return Inertia::render('Gestion/Clients/Show', [
            'client' => $this->presenter($client),
            'commandes' => $commandes,
        ]);
    }

    public function edit(Client $client): Response
    {
        $client->load('user');

        return Inertia::render('Gestion/Clients/Form', [
            'client' => $this->presenter($client),
            'statuts' => StatutCompte::options(),
        ]);
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        $this->comptes->modifierClient($client, $request->validated());

        return redirect()->route('gestion.clients.show', $client)->with('success', 'Client modifié.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $this->suppressions->supprimerClient($client);

        return redirect()->route('gestion.clients.index')->with('success', 'Client supprimé.');
    }

    /** Données exposées au front : on choisit les champs, on n'envoie pas le modèle entier. */
    private function presenter(Client $client): array
    {
        return [
            'id' => $client->id,
            'nom' => $client->user->nom,
            'prenom' => $client->user->prenom,
            'email' => $client->user->email,
            'telephone' => $client->user->telephone,
            'adresse' => $client->adresse,
            'statut' => $client->statut->value,
            'cree_le' => $client->created_at->format('d/m/Y'),
        ];
    }
        /** Recherche de clients actifs pour le formulaire de commande (réponse JSON, 10 résultats au plus). */
    public function recherche(Request $request): \Illuminate\Http\JsonResponse
    {
        $terme = $request->string('q')->trim()->toString();

        $clients = Client::query()
            ->with('user:id,nom,prenom,telephone')
            ->where('statut', StatutCompte::ACTIF->value)
            ->when($terme !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where(fn ($w) => $w
                ->where('nom', 'like', "%{$terme}%")
                ->orWhere('prenom', 'like', "%{$terme}%")
                ->orWhere('telephone', 'like', "%{$terme}%")
                ->orWhere('email', 'like', "%{$terme}%"))))
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (Client $client) => [
                'id' => $client->id,
                'libelle' => $client->user->prenom . ' ' . $client->user->nom . ' · ' . $client->user->telephone,
            ]);

        return response()->json($clients);
    }
}