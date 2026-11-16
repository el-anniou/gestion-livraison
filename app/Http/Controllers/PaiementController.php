<?php

namespace App\Http\Controllers;

use App\Enums\ModePaiement;
use App\Enums\PaiementStatut;
use App\Enums\Role;
use App\Http\Requests\AnnulationPaiementRequest;
use App\Http\Requests\PaiementRequest;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Paiement;
use App\Services\PaiementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaiementController extends Controller
{
    public function __construct(private PaiementService $service) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Paiement::class);

        $user = $request->user();
        $personnel = $user->aLeRole(Role::ADMINISTRATEUR, Role::AGENT);

        $f = $request->validate([
            'statut' => ['nullable', Rule::enum(PaiementStatut::class)],
            'mode' => ['nullable', Rule::enum(ModePaiement::class)],
            'livreur' => ['nullable', 'integer', 'exists:livreurs,id'],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
        ]);

        $requete = Paiement::query()
            // Un client ne voit que les paiements de ses propres commandes
            ->when(! $personnel, fn ($q) => $q->whereHas('commande', fn ($c) => $c->where('client_id', $user->client?->id ?? 0)))
            ->when($f['statut'] ?? null, fn ($q, $v) => $q->where('statut', $v))
            ->when($f['mode'] ?? null, fn ($q, $v) => $q->where('mode_paiement', $v))
            ->when($personnel ? ($f['livreur'] ?? null) : null, fn ($q, $v) => $q
                ->whereIn('saisi_par', Livreur::whereKey($v)->select('user_id')))
            ->when($f['du'] ?? null, fn ($q, $v) => $q->whereDate('date_paiement', '>=', $v))
            ->when($f['au'] ?? null, fn ($q, $v) => $q->whereDate('date_paiement', '<=', $v));

        // Total encaissé sur la sélection (paiements valides seulement)
        $total = (int) (clone $requete)->where('statut', PaiementStatut::PAYE->value)->sum('montant');

        $paiements = $requete
            ->with(['commande:id,reference,client_id', 'commande.client.user:id,nom,prenom', 'saisiPar:id,nom,prenom', 'annulePar:id,nom,prenom'])
            ->latest('date_paiement')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Paiement $p) => [
                'id' => $p->id,
                'reference' => $p->reference,
                'commande_id' => $p->commande->id,
                'commande_reference' => $p->commande->reference,
                'client' => $p->commande->client->user->prenom . ' ' . $p->commande->client->user->nom,
                'montant' => $p->montant,
                'mode' => $p->mode_paiement->label(),
                'date' => $p->date_paiement->format('d/m/Y H:i'),
                'statut' => $p->statut->value,
                'statut_libelle' => $p->statut->label(),
                'saisi_par' => $p->saisiPar->prenom . ' ' . $p->saisiPar->nom,
                'annulation' => $p->statut === PaiementStatut::ANNULE ? [
                    'par' => $p->annulePar ? $p->annulePar->prenom . ' ' . $p->annulePar->nom : null,
                    'le' => $p->annule_le?->format('d/m/Y H:i'),
                    'motif' => $p->motif_annulation,
                ] : null,
                'peut_valider' => $user->can('valider', $p) && $p->statut === PaiementStatut::EN_ATTENTE,
                'peut_annuler' => $user->can('annuler', $p) && $p->statut->peutPasserA(PaiementStatut::ANNULE),
            ]);

        return Inertia::render('Paiements/Index', [
            'paiements' => $paiements,
            'total' => $total,
            'filtres' => $request->only(['statut', 'mode', 'livreur', 'du', 'au']),
            'statuts' => PaiementStatut::options(),
            'modes' => ModePaiement::options(),
            'livreurs' => $personnel
                ? Livreur::with('user:id,nom,prenom')->get()
                    ->map(fn (Livreur $l) => ['id' => $l->id, 'libelle' => $l->user->prenom . ' ' . $l->user->nom])
                    ->sortBy('libelle')->values()->all()
                : [],
            'personnel' => $personnel,
        ]);
    }

    /** Enregistrement d'un paiement : le personnel à l'agence, le livreur à la livraison. */
    public function store(PaiementRequest $request, Commande $commande): RedirectResponse
    {
        $paiement = $this->service->enregistrer($request->user(), $commande, $request->validated());

        $suite = $paiement->statut === PaiementStatut::EN_ATTENTE ? ' (en attente de validation)' : '';

        return back()->with('success', "Paiement {$paiement->reference} enregistré{$suite} : " . number_format($paiement->montant, 0, ',', ' ') . ' Ar.');
    }

    public function valider(Paiement $paiement): RedirectResponse
    {
        $this->authorize('valider', $paiement);

        $this->service->valider($paiement);

        return back()->with('success', "Paiement {$paiement->reference} validé.");
    }

    public function annuler(AnnulationPaiementRequest $request, Paiement $paiement): RedirectResponse
    {
        $this->service->annuler($paiement, $request->user(), $request->validated('motif_annulation'));

        return back()->with('success', "Paiement {$paiement->reference} annulé.");
    }
}