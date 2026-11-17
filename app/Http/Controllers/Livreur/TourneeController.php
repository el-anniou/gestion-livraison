<?php

namespace App\Http\Controllers\Livreur;

use App\Enums\ColisStatut;
use App\Enums\IssueLivraison;
use App\Enums\ModePaiement;
use App\Enums\MotifEchec;
use App\Enums\PaiementStatut;
use App\Enums\TourneeStatut;
use App\Http\Controllers\Controller;
use App\Http\Requests\EchecRequest;
use App\Http\Requests\LivraisonRequest;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livraison;
use App\Models\Tournee;
use App\Services\LivraisonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Espace du livreur : il ne voit et n'exécute que ses propres tournées. */
class TourneeController extends Controller
{
    public function __construct(private LivraisonService $service) {}

    /** Les tournées à effectuer : planifiées et en cours. Pas d'historique : une tournée terminée disparaît de la liste. */
    public function index(Request $request): Response
    {
        $livreur = $request->user()->livreur;
        abort_if($livreur === null, 403);

        $tournees = Tournee::query()
            ->where('livreur_id', $livreur->id)
            ->whereIn('statut', [TourneeStatut::PLANIFIEE->value, TourneeStatut::EN_COURS->value])
            ->withCount([
                'colis',
                'colis as restants_count' => fn ($q) => $q->where('colis.statut', ColisStatut::EN_LIVRAISON->value),
            ])
            // La tournée en cours d'abord, puis les planifiées de la plus proche à la plus lointaine
            ->orderByRaw("case statut when 'EN_COURS' then 0 else 1 end")
            ->orderBy('date_tournee')
            ->orderBy('heure_depart')
            ->paginate(10)
            ->through(fn (Tournee $t) => [
                'id' => $t->id,
                'reference' => $t->reference,
                'date' => $t->date_tournee->format('d/m/Y'),
                'aujourdhui' => $t->date_tournee->isToday(),
                'creneau' => substr($t->heure_depart, 0, 5) . ' – ' . substr($t->heure_fin, 0, 5),
                'colis_count' => $t->colis_count,
                'restants_count' => $t->restants_count,
                'statut' => $t->statut->value,
                'statut_libelle' => $t->statut->label(),
            ]);

        return Inertia::render('Livreur/Tournees/Index', [
            'tournees' => $tournees,
        ]);
    }

    public function show(Request $request, Tournee $tournee): Response
    {
        $this->authorize('view', $tournee);

        $user = $request->user();

        $colis = $tournee->colis()
            ->with(['commande.client.user:id,nom,prenom,telephone', 'commande.zone:id,nom'])
            ->orderBy('tournee_details.ordre')
            ->get();

        // Résultat de la dernière tentative de chaque colis dans cette tournée
        $resultats = Livraison::where('tournee_id', $tournee->id)->orderBy('id')->get()->keyBy('colis_id');

        $restants = $colis->where('statut', ColisStatut::EN_LIVRAISON)->count();

        // Commandes entièrement livrées que le livreur doit encaisser avant de pouvoir terminer
        $aEncaisser = $tournee->statut === TourneeStatut::EN_COURS ? $this->service->commandesAEncaisser($tournee) : collect();

        // Commandes de la tournée avec leur état d'encaissement
        $commandes = Commande::query()
            ->whereIn('id', $colis->pluck('commande_id')->unique())
            ->with(['client.user:id,nom,prenom', 'paiements' => fn ($q) => $q->where('statut', '!=', PaiementStatut::ANNULE->value)])
            ->orderBy('id')
            ->get()
            ->map(function (Commande $commande) use ($user) {
                $paiement = $commande->paiements->first();

                return [
                    'id' => $commande->id,
                    'reference' => $commande->reference,
                    'client' => $commande->client->user->prenom . ' ' . $commande->client->user->nom,
                    'montant' => $commande->montant,
                    'statut' => $commande->statut->value,
                    'statut_libelle' => $commande->statut->label(),
                    'a_encaisser' => $commande->statut->permetEncaissement()
                        && $paiement === null
                        && $user->can('encaisser', $commande),
                    'paiement' => $paiement ? [
                        'reference' => $paiement->reference,
                        'montant' => $paiement->montant,
                        'mode' => $paiement->mode_paiement->label(),
                        'date' => $paiement->date_paiement->format('d/m/Y H:i'),
                        'statut' => $paiement->statut->value,
                        'statut_libelle' => $paiement->statut->label(),
                    ] : null,
                ];
            })
            ->values();

        return Inertia::render('Livreur/Tournees/Show', [
            'tournee' => [
                'id' => $tournee->id,
                'reference' => $tournee->reference,
                'date' => $tournee->date_tournee->format('d/m/Y'),
                'creneau' => substr($tournee->heure_depart, 0, 5) . ' – ' . substr($tournee->heure_fin, 0, 5),
                'statut' => $tournee->statut->value,
                'statut_libelle' => $tournee->statut->label(),
            ],
            'colis' => $colis->map(fn (Colis $c) => [
                'id' => $c->id,
                'ordre' => $c->pivot->ordre,
                'reference' => $c->reference,
                'description' => $c->description,
                'poids' => $c->poids,
                'fragile' => $c->fragile,
                'client' => $c->commande->client->user->prenom . ' ' . $c->commande->client->user->nom,
                'telephone' => $c->commande->client->user->telephone,
                'adresse' => $c->commande->adresse_destination,
                'zone' => $c->commande->zone->nom,
                'statut' => $c->statut->value,
                'statut_libelle' => $c->statut->label(),
                'a_traiter' => $tournee->statut === TourneeStatut::EN_COURS && $c->statut === ColisStatut::EN_LIVRAISON,
                'resultat' => ($l = $resultats->get($c->id)) ? [
                    'issue' => $l->issue->value,
                    'libelle' => $l->issue === IssueLivraison::SUCCES
                        ? 'Livré, reçu par ' . $l->nom_receptionnaire
                        : 'Échec : ' . $l->motif_echec->label(),
                    'date' => $l->date_heure->format('d/m/Y H:i'),
                ] : null,
            ]),
            'commandes' => $commandes,
            'modes' => ModePaiement::options(),
            'motifs' => MotifEchec::options(),
            'droits' => [
                // Dès que la tournée est planifiée et contient des colis : plus de condition de date
                'demarrer' => $tournee->statut === TourneeStatut::PLANIFIEE && $colis->isNotEmpty(),
                'demarrage_differe' => false,
                // Tous les colis traités ET toutes les commandes livrées encaissées
                'terminer' => $tournee->statut === TourneeStatut::EN_COURS && $restants === 0 && $aEncaisser->isEmpty(),
                'a_encaisser_refs' => $aEncaisser->pluck('reference')->values(),
                'restants' => $restants,
            ],
        ]);
    }

    public function demarrer(Request $request, Tournee $tournee): RedirectResponse
    {
        $this->authorize('executer', $tournee);

        $this->service->demarrer($tournee, $request->user());

        return back()->with('success', 'Tournée démarrée : tous les colis sont en cours de livraison.');
    }

    public function livrer(LivraisonRequest $request, Tournee $tournee, Colis $colis): RedirectResponse
    {
        $this->service->livrer($tournee, $colis, $request->user(), $request->validated());

        return back()->with('success', "{$colis->reference} : livraison enregistrée.");
    }

    public function echec(EchecRequest $request, Tournee $tournee, Colis $colis): RedirectResponse
    {
        $this->service->signalerEchec($tournee, $colis, $request->user(), $request->validated());

        return back()->with('success', "{$colis->reference} : échec de livraison enregistré.");
    }

    public function terminer(Tournee $tournee): RedirectResponse
    {
        $this->authorize('executer', $tournee);

        $this->service->terminer($tournee);

        return back()->with('success', 'Tournée terminée.');
    }
}