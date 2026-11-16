<?php

namespace App\Http\Controllers\Gestion;

use App\Enums\StatutLivreur;
use App\Enums\TypeVehicule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gestion\LivreurRequest;
use App\Models\Livreur;
use App\Models\Tournee;
use App\Services\CompteService;
use App\Services\SuppressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LivreurController extends Controller
{
    public function __construct(
        private CompteService $comptes,
        private SuppressionService $suppressions,
    ) {}

    public function index(Request $request): Response
    {
        $recherche = $request->string('q')->trim()->toString();
        $statut = $request->string('statut')->toString();

        $livreurs = Livreur::query()
            ->with('user')
            ->whereHas('user', fn ($u) => $u->whereNull('supprime_le'))
            ->withCount('tournees')
            ->when($recherche !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('numero_vehicule', 'like', "%{$recherche}%")
                ->orWhereHas('user', fn ($u) => $u->where(fn ($x) => $x
                    ->where('nom', 'like', "%{$recherche}%")
                    ->orWhere('prenom', 'like', "%{$recherche}%")
                    ->orWhere('telephone', 'like', "%{$recherche}%")))))
            ->when(StatutLivreur::tryFrom($statut), fn ($q, $s) => $q->where('statut', $s->value))
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Livreur $livreur) => [
                ...$this->presenter($livreur),
                'tournees_count' => $livreur->tournees_count,
                'raison_suppression' => $this->suppressions->obstacleLivreur($livreur),
            ]);

        return Inertia::render('Gestion/Livreurs/Index', [
            'livreurs' => $livreurs,
            'filtres' => ['q' => $recherche, 'statut' => $statut],
            'statuts' => StatutLivreur::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Gestion/Livreurs/Form', [
            'livreur' => null,
            'statuts' => StatutLivreur::options(),
            'vehicules' => TypeVehicule::options(),
        ]);
    }

    public function store(LivreurRequest $request): RedirectResponse
    {
        $livreur = $this->comptes->creerLivreur($request->validated());

        return redirect()->route('gestion.livreurs.show', $livreur)->with('success', 'Livreur créé.');
    }

    public function show(Livreur $livreur): Response
    {
        $livreur->load('user');

        $tournees = $livreur->tournees()
            ->withCount('colis')
            ->latest('date_tournee')
            ->paginate(10)
            ->through(fn (Tournee $tournee) => [
                'id' => $tournee->id,
                'reference' => $tournee->reference,
                'date' => $tournee->date_tournee->format('d/m/Y'),
                'creneau' => substr($tournee->heure_depart, 0, 5) . ' – ' . substr($tournee->heure_fin, 0, 5),
                'colis_count' => $tournee->colis_count,
                'statut' => $tournee->statut->label(),
            ]);

        return Inertia::render('Gestion/Livreurs/Show', [
            'livreur' => $this->presenter($livreur),
            'tournees' => $tournees,
        ]);
    }

    public function edit(Livreur $livreur): Response
    {
        $livreur->load('user');

        return Inertia::render('Gestion/Livreurs/Form', [
            'livreur' => $this->presenter($livreur),
            'statuts' => StatutLivreur::options(),
            'vehicules' => TypeVehicule::options(),
        ]);
    }

    public function update(LivreurRequest $request, Livreur $livreur): RedirectResponse
    {
        $this->comptes->modifierLivreur($livreur, $request->validated());

        return redirect()->route('gestion.livreurs.show', $livreur)->with('success', 'Livreur modifié.');
    }

    public function destroy(Livreur $livreur): RedirectResponse
    {
        $this->suppressions->supprimerLivreur($livreur);

        return redirect()->route('gestion.livreurs.index')->with('success', 'Livreur supprimé.');
    }

    private function presenter(Livreur $livreur): array
    {
        return [
            'id' => $livreur->id,
            'nom' => $livreur->user->nom,
            'prenom' => $livreur->user->prenom,
            'email' => $livreur->user->email,
            'telephone' => $livreur->user->telephone,
            'type_vehicule' => $livreur->type_vehicule->value,
            'vehicule' => $livreur->type_vehicule->label() . ' · ' . $livreur->numero_vehicule,
            'numero_vehicule' => $livreur->numero_vehicule,
            'statut' => $livreur->statut->value,
            'inscrit_le' => $livreur->date_inscription->format('d/m/Y'),
        ];
    }
}