<?php

namespace App\Http\Controllers;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\ModePaiement;
use App\Enums\PaiementStatut;
use App\Enums\Priorite;
use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Enums\TypeLivraison;
use App\Http\Requests\CommandeRequest;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Models\Zone;
use App\Services\AvancementGroupeService;
use App\Services\ChangementStatutService;
use App\Services\CommandeService;
use App\Services\MontantCommandeService;
use App\Services\SuppressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CommandeController extends Controller
{
    public function __construct(
        private CommandeService $service,
        private ChangementStatutService $statuts,
        private AvancementGroupeService $groupes,
        private SuppressionService $suppressions,
        private MontantCommandeService $montants,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Commande::class);

        $user = $request->user();
        $personnel = $user->aLeRole(Role::ADMINISTRATEUR, Role::AGENT);

        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'statut' => ['nullable', Rule::enum(CommandeStatut::class)],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
            'montant_min' => ['nullable', 'integer', 'min:0'],
            'montant_max' => ['nullable', 'integer', 'min:0'],
            'a_traiter' => ['nullable', 'boolean'],
            'a_receptionner' => ['nullable', 'boolean'],
            'impayees' => ['nullable', 'boolean'],
        ]);

        $commandes = Commande::query()
            ->with([
                'client.user:id,nom,prenom,telephone',
                'zone:id,nom',
                'paiements' => fn ($q) => $q->where('statut', '!=', PaiementStatut::ANNULE->value),
            ])
            ->withCount([
                'colis',
                'colis as colis_actifs_count' => fn ($q) => $q->where('statut', '!=', ColisStatut::ANNULE->value),
            ])
            // Un client ne voit que ses commandes : le filtre est appliqué ici, avant tout autre critère
            ->when(! $personnel, fn ($q) => $q->where('client_id', $user->client?->id ?? 0))
            // Onglets du personnel : les mêmes définitions que les compteurs de l'accueil
            ->when($personnel && $request->boolean('a_traiter'), fn ($q) => $q->aTraiter())
            ->when($personnel && $request->boolean('a_receptionner'), fn ($q) => $q->aReceptionner())
            ->when($personnel && $request->boolean('impayees'), fn ($q) => $q->impayees())
            ->when($f['q'] ?? null, fn ($q, $terme) => $q->where(fn ($w) => $w
                ->where('reference', 'like', "%{$terme}%")
                ->when($personnel, fn ($w) => $w->orWhereHas('client.user', fn ($u) => $u
                    ->where('nom', 'like', "%{$terme}%")
                    ->orWhere('prenom', 'like', "%{$terme}%")
                    ->orWhere('telephone', 'like', "%{$terme}%")))))
            ->when($f['statut'] ?? null, fn ($q, $statut) => $q->where('statut', $statut))
            ->when($f['du'] ?? null, fn ($q, $date) => $q->whereDate('date_commande', '>=', $date))
            ->when($f['au'] ?? null, fn ($q, $date) => $q->whereDate('date_commande', '<=', $date))
            ->when(isset($f['montant_min']), fn ($q) => $q->where('montant', '>=', $f['montant_min']))
            ->when(isset($f['montant_max']), fn ($q) => $q->where('montant', '<=', $f['montant_max']))
            ->latest('date_commande')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Commande $commande) => [
                'id' => $commande->id,
                'reference' => $commande->reference,
                'date' => $commande->date_commande->format('d/m/Y H:i'),
                'client' => $commande->client->user->prenom . ' ' . $commande->client->user->nom,
                'telephone' => $commande->client->user->telephone,
                'zone' => $commande->zone->nom,
                'colis_count' => $commande->colis_count,
                'montant' => $commande->montant,
                'statut' => $commande->statut->value,
                'statut_libelle' => $commande->statut->label(),
                'reglement' => ['valeur' => $commande->etatReglement()->value, 'libelle' => $commande->etatReglement()->label()],
                // Actions rapides pour le personnel : confirmer en un clic, ou compléter une commande sans colis
                'peut_confirmer' => $personnel && $commande->statut === CommandeStatut::EN_ATTENTE && $commande->colis_actifs_count > 0,
                'a_completer' => $personnel && $commande->statut === CommandeStatut::EN_ATTENTE && $commande->colis_actifs_count === 0,
            ]);

        return Inertia::render('Commandes/Index', [
            'commandes' => $commandes,
            'filtres' => $request->only(['q', 'statut', 'du', 'au', 'montant_min', 'montant_max', 'a_traiter', 'a_receptionner', 'impayees']),
            'statuts' => CommandeStatut::options(),
            'personnel' => $personnel,
            'peut_creer' => $user->can('create', Commande::class),
            'a_affecter_total' => $personnel ? app(\App\Services\AffectationService::class)->commandesAffectables()->count() : null,
            'compteurs' => $personnel ? [
                'a_traiter' => Commande::aTraiter()->count(),
                'a_receptionner' => Commande::aReceptionner()->count(),
                'impayees' => Commande::impayees()->count(),
            ] : null,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Commande::class);

        return Inertia::render('Commandes/Form', [
            'commande' => null,
            'estClient' => $request->user()->aLeRole(Role::CLIENT),
            'zones' => $this->zonesActives(),
            'types' => TypeLivraison::options(),
            'priorites' => Priorite::options(),
            'adresseAgence' => Parametre::valeur('adresse_agence', 'Agence principale'),
        ]);
    }

    public function store(CommandeRequest $request): RedirectResponse
    {
        $commande = $this->service->creer($request->user(), $request->validated());

        // Saisie en une étape : le personnel peut confirmer la commande dès sa création (un client, jamais)
        if (! $request->user()->aLeRole(Role::CLIENT) && $request->boolean('confirmer')) {
            $this->service->confirmer($commande);

            return redirect()->route('commandes.show', $commande)->with('success', 'Commande enregistrée et confirmée.');
        }

        return redirect()->route('commandes.show', $commande)->with('success', 'Commande enregistrée.');
    }

    public function show(Request $request, Commande $commande): Response
    {
        $this->authorize('view', $commande);

        $commande->load([
            'client.user',
            'zone',
            'createur:id,nom,prenom',
            'colis' => fn ($q) => $q->orderBy('id'),
            'paiements' => fn ($q) => $q->with(['saisiPar:id,nom,prenom', 'annulePar:id,nom,prenom'])->orderBy('id'),
        ]);

        $user = $request->user();
        $personnel = $user->aLeRole(Role::ADMINISTRATEUR, Role::AGENT);
        $modifiable = $user->can('update', $commande) && $commande->estModifiable();
        $dejaPayee = $commande->paiementActif() !== null;
        $etat = $commande->etatReglement();
        $cible = $personnel && $user->can('avancerColis', $commande) ? $this->groupes->cible($commande) : null;

        return Inertia::render('Commandes/Show', [
            'commande' => [
                'id' => $commande->id,
                'reference' => $commande->reference,
                'date' => $commande->date_commande->format('d/m/Y H:i'),
                'client' => [
                    'id' => $commande->client->id,
                    'nom' => $commande->client->user->prenom . ' ' . $commande->client->user->nom,
                    'telephone' => $commande->client->user->telephone,
                ],
                'zone' => $commande->zone->nom,
                'adresse_depart' => $commande->adresse_depart,
                'adresse_destination' => $commande->adresse_destination,
                'type_livraison' => $commande->type_livraison->label(),
                'priorite' => $commande->priorite->label(),
                'montant' => $commande->montant,
                'statut' => $commande->statut->value,
                'statut_libelle' => $commande->statut->label(),
                'cree_par' => $commande->createur->prenom . ' ' . $commande->createur->nom,
            ],
            // Chaque colis porte ses propres actions : on travaille depuis la commande
            'colis' => $commande->colis->map(fn (Colis $colis) => $this->presenterColis($colis, $commande, $personnel, $modifiable)),
            'paiements' => $commande->paiements->map(fn (Paiement $p) => [
                'id' => $p->id,
                'reference' => $p->reference,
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
            ]),
            'modes' => ModePaiement::options(),
            'reglement' => ['valeur' => $etat->value, 'libelle' => $etat->label()],
            'detail' => $personnel ? $this->detailPrix($commande) : null,
            'personnel' => $personnel,
            'droits' => [
                'modifier' => $modifiable,
                'confirmer' => $user->can('confirmer', $commande)
                    && $commande->statut === CommandeStatut::EN_ATTENTE
                    && $commande->colis->contains(fn (Colis $c) => $c->statut !== ColisStatut::ANNULE),
                'annuler' => $user->can('annuler', $commande) && $commande->peutEtreAnnulee(),
                // Faire avancer tous les colis d'une étape : « Tout passer à : … »
                'avancer_tous' => $cible !== null,
                'cible_groupee' => $cible?->label(),
                // Le personnel enregistre le paiement à l'agence ; le livreur le fait depuis sa tournée
                'encaisser' => $commande->statut->permetEncaissement() && ! $dejaPayee && $user->can('encaisser', $commande),
                'supprimer' => $user->can('delete', $commande) && $this->suppressions->obstacleCommande($commande) === null,
            ],
        ]);
    }

    public function edit(Commande $commande): Response|RedirectResponse
    {
        $this->authorize('update', $commande);

        if (! $commande->estModifiable()) {
            return redirect()->route('commandes.show', $commande)
                ->with('error', 'Cette commande ne peut plus être modifiée : elle est déjà en cours de traitement.');
        }

        return Inertia::render('Commandes/Form', [
            'commande' => [
                'id' => $commande->id,
                'reference' => $commande->reference,
                'zone_id' => $commande->zone_id,
                'adresse_depart' => $commande->adresse_depart,
                'adresse_destination' => $commande->adresse_destination,
                'type_livraison' => $commande->type_livraison->value,
                'priorite' => $commande->priorite->value,
            ],
            'estClient' => false,
            'zones' => $this->zonesActives(),
            'types' => TypeLivraison::options(),
            'priorites' => Priorite::options(),
            'adresseAgence' => Parametre::valeur('adresse_agence', 'Agence principale'),
        ]);
    }

    public function update(CommandeRequest $request, Commande $commande): RedirectResponse
    {
        $this->service->modifier($commande, $request->validated());

        return redirect()->route('commandes.show', $commande)->with('success', 'Commande modifiée.');
    }

    public function confirmer(Commande $commande): RedirectResponse
    {
        $this->authorize('confirmer', $commande);

        $this->service->confirmer($commande);

        return back()->with('success', 'Commande confirmée.');
    }

    public function annuler(Request $request, Commande $commande): RedirectResponse
    {
        $this->authorize('annuler', $commande);

        $this->service->annuler($commande, $request->user());

        // Une commande annulée est supprimée avec ses colis, sauf si un paiement ou une tentative de livraison en garde la trace
        if ($this->suppressions->supprimerCommandeAnnulee($commande->fresh())) {
            return redirect()->route('commandes.index')->with('success', 'Commande annulée et supprimée avec ses colis.');
        }

        return back()->with('success', 'Commande annulée (conservée : un paiement ou une tentative de livraison en garde la trace).');
    }

    /** Fait avancer d'une étape tous les colis les moins avancés de la commande. */
    public function avancer(Request $request, Commande $commande): RedirectResponse
    {
        $this->authorize('avancerColis', $commande);

        $nombre = $this->groupes->avancer($commande, $request->user());

        return back()->with('success', $nombre . ' colis avancé(s) d\'une étape.');
    }

    public function destroy(Commande $commande): RedirectResponse
    {
        $this->authorize('delete', $commande);

        $this->suppressions->supprimerCommande($commande);

        return redirect()->route('commandes.index')->with('success', 'Commande supprimée.');
    }

    /** Détail du calcul affiché au personnel, seulement s'il correspond au montant enregistré (un montant figé peut dater d'une ancienne grille). */
    private function detailPrix(Commande $commande): ?array
    {
        if ((int) $commande->montant <= 0) {
            return null;
        }

        try {
            $devis = $this->montants->devis($commande);
        } catch (\Illuminate\Validation\ValidationException) {
            return null;
        }

        return $devis->montant === (int) $commande->montant
            ? ['lignes' => $devis->lignes, 'coefficient' => $devis->coefficient]
            : null;
    }

    /** Un colis et tout ce que l'utilisateur peut faire dessus, depuis la commande. */
    private function presenterColis(Colis $colis, Commande $commande, bool $personnel, bool $modifiable): array
    {
        // La commande est déjà chargée : on évite de la relire pour chaque colis
        $colis->setRelation('commande', $commande);

        $suivante = $personnel ? $this->statuts->etapeSuivante($colis) : null;

        return [
            'id' => $colis->id,
            'reference' => $colis->reference,
            'description' => $colis->description,
            'poids' => $colis->poids,
            'fragile' => $colis->fragile,
            'statut' => $colis->statut->value,
            'statut_libelle' => $colis->statut->label(),
            'droits' => [
                'modifier' => $modifiable && $colis->statut === ColisStatut::CREE,
                'avancer' => $suivante !== null,
                'etape_suivante' => $suivante?->label(),
                'annuler' => $personnel && $this->statuts->peutEtreAnnule($colis),
                'supprimer' => $personnel && $this->suppressions->obstacleColis($colis) === null,
            ],
        ];
    }

    private function zonesActives()
    {
        return Zone::where('statut', StatutCompte::ACTIF->value)->orderBy('nom')->get(['id', 'nom', 'description', 'tarif_base']);
    }
}