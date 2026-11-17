<?php

namespace App\Http\Controllers;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\IssueLivraison;
use App\Enums\PaiementStatut;
use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Enums\StatutLivreur;
use App\Enums\TourneeStatut;
use App\Models\Commande;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\Paiement;
use App\Models\Tarif;
use App\Models\Tournee;
use App\Models\User;
use App\Models\Zone;
use App\Services\AffectationService;
use App\Services\ApercuOperationnelService;
use App\Services\GrilleTarifaireService;
use App\Services\TableauDeBordService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private AffectationService $affectation) {}

    public function __invoke(
        Request $request,
        TableauDeBordService $tableau,
        GrilleTarifaireService $grille,
        ApercuOperationnelService $operations,
    ): Response {
        $user = $request->user();
        $personnel = $user->aLeRole(Role::ADMINISTRATEUR, Role::AGENT);
        $administrateur = $user->aLeRole(Role::ADMINISTRATEUR);

        $periode = $request->integer('periode');
        $periode = in_array($periode, [7, 30, 90], true) ? $periode : 7;

        return Inertia::render('Dashboard', [
            'afaire' => fn () => $personnel ? $this->afaire() : [],
            'apercu' => fn () => $administrateur ? $this->apercuAdministration() : [],
            'tableau' => fn () => $personnel ? $tableau->donnees($periode, $administrateur) : null,
            'operations' => fn () => $personnel ? $operations->donnees($periode) : null,
            'grille' => fn () => $user->aLeRole(Role::CLIENT) ? $grille->donnees() : null,
            'suivi' => fn () => $user->aLeRole(Role::CLIENT) ? $this->suiviClient($user) : null,
            'livreur' => fn () => $user->aLeRole(Role::LIVREUR) ? $this->resumeLivreur($user) : null,
        ]);
    }

    /** Ce que le personnel a à faire : chaque carte porte son nombre et mène à la liste déjà filtrée. */
    private function afaire(): array
    {
        $aujourdhui = today()->toDateString();

        return [
            [
                'cle' => 'a_traiter',
                'libelle' => 'Commandes à traiter',
                'detail' => 'En attente : enregistrer les colis, puis confirmer',
                'nombre' => Commande::aTraiter()->count(),
                'url' => route('commandes.index', ['a_traiter' => 1]),
            ],
            [
                'cle' => 'a_receptionner',
                'libelle' => 'Colis à réceptionner',
                'detail' => 'Commandes confirmées dont des colis ne sont pas encore à l\'agence',
                'nombre' => Commande::aReceptionner()->count(),
                'url' => route('commandes.index', ['a_receptionner' => 1]),
            ],
            [
                'cle' => 'a_affecter',
                'libelle' => 'Commandes à affecter',
                'detail' => 'Prêtes à partir : tous leurs colis sont à l\'agence',
                'nombre' => $this->affectation->commandesAffectables()->count(),
                'url' => route('gestion.affectation.index'),
            ],
            [
                'cle' => 'tournees_du_jour',
                'libelle' => 'Tournées du jour',
                'detail' => 'Planifiées ou en cours aujourd\'hui',
                'nombre' => Tournee::actives()->whereDate('date_tournee', $aujourdhui)->count(),
                'url' => route('gestion.tournees.index', ['du' => $aujourdhui, 'au' => $aujourdhui]),
            ],
            [
                'cle' => 'impayees',
                'libelle' => 'Livrées non payées',
                'detail' => 'Commandes livrées sans paiement enregistré',
                'nombre' => Commande::impayees()->count(),
                'url' => route('commandes.index', ['impayees' => 1]),
            ],
            [
                'cle' => 'a_valider',
                'libelle' => 'Paiements à valider',
                'detail' => 'Mobile money ou carte annoncés, pas encore vérifiés',
                'nombre' => Paiement::where('statut', PaiementStatut::EN_ATTENTE->value)->count(),
                'url' => route('paiements.index', ['statut' => PaiementStatut::EN_ATTENTE->value]),
            ],
        ];
    }

    /** Aperçu du paramétrage, pour l'administrateur : zones, tarifs et comptes en service. */
    private function apercuAdministration(): array
    {
        return [
            [
                'cle' => 'zones',
                'libelle' => 'Zones actives',
                'detail' => 'Arrondissements proposés aux commandes',
                'nombre' => Zone::where('statut', StatutCompte::ACTIF->value)->count(),
                'url' => route('admin.zones.index'),
            ],
            [
                'cle' => 'tarifs',
                'libelle' => 'Tranches de poids actives',
                'detail' => 'Prises en compte dans le calcul des prix',
                'nombre' => Tarif::where('actif', true)->count(),
                'url' => route('admin.tarifs.index'),
            ],
            [
                'cle' => 'agents',
                'libelle' => 'Agents actifs',
                'detail' => 'Comptes du personnel en service',
                'nombre' => User::where('role', Role::AGENT->value)
                    ->where('statut', StatutCompte::ACTIF->value)
                    ->whereNull('supprime_le')
                    ->count(),
                'url' => route('admin.utilisateurs.index'),
            ],
            [
                'cle' => 'livreurs',
                'libelle' => 'Livreurs actifs',
                'detail' => 'Disponibles pour de nouvelles tournées',
                'nombre' => Livreur::where('statut', StatutLivreur::ACTIF->value)->count(),
                'url' => route('gestion.livreurs.index'),
            ],
        ];
    }

    /** Le point de vue du client : ses commandes en cours et sa dernière commande. */
    private function suiviClient(User $user): array
    {
        $client = $user->client;

        if ($client === null) {
            return ['en_cours' => 0, 'livrees' => 0, 'derniere' => null, 'peut_commander' => false];
        }

        $derniere = $client->commandes()->withCount('colis')->latest('date_commande')->first();

        return [
            'en_cours' => $client->commandes()->whereIn('statut', [
                CommandeStatut::EN_ATTENTE->value,
                CommandeStatut::CONFIRMEE->value,
                CommandeStatut::EN_PREPARATION->value,
                CommandeStatut::EN_LIVRAISON->value,
            ])->count(),
            'livrees' => $client->commandes()->where('statut', CommandeStatut::LIVREE->value)->count(),
            'peut_commander' => $user->can('create', Commande::class),
            'derniere' => $derniere ? [
                'reference' => $derniere->reference,
                'statut' => $derniere->statut->value,
                'statut_libelle' => $derniere->statut->label(),
                'colis_count' => $derniere->colis_count,
                'montant' => $derniere->montant,
                'lien' => route('commandes.show', $derniere->id),
            ] : null,
        ];
    }

    /** L'accueil du livreur : sa tournée en cours avec sa progression, la prochaine, et ses livraisons du jour. */
    private function resumeLivreur(User $user): array
    {
        $livreur = $user->livreur;

        $vide = [
            'en_cours' => null,
            'en_cours_id' => null,
            'total' => 0,
            'restants' => 0,
            'a_effectuer' => 0,
            'prochaine' => null,
            'livres_aujourdhui' => 0,
        ];

        if ($livreur === null) {
            return $vide;
        }

        $tournees = Tournee::where('livreur_id', $livreur->id)
            ->whereIn('statut', [TourneeStatut::PLANIFIEE->value, TourneeStatut::EN_COURS->value])
            ->withCount([
                'colis',
                'colis as restants_count' => fn ($q) => $q->where('colis.statut', ColisStatut::EN_LIVRAISON->value),
            ])
            ->orderBy('date_tournee')
            ->orderBy('heure_depart')
            ->get();

        $enCours = $tournees->first(fn (Tournee $t) => $t->statut === TourneeStatut::EN_COURS);
        $prochaine = $tournees->first(fn (Tournee $t) => $t->statut === TourneeStatut::PLANIFIEE);

        $livres = Livraison::whereIn('tournee_id', Tournee::where('livreur_id', $livreur->id)->pluck('id'))
            ->where('issue', IssueLivraison::SUCCES->value)
            ->whereDate('date_heure', today())
            ->count();

        return [
            'en_cours' => $enCours?->reference,
            'en_cours_id' => $enCours?->id,
            'total' => $enCours?->colis_count ?? 0,
            'restants' => $enCours?->restants_count ?? 0,
            'a_effectuer' => $tournees->count(),
            'prochaine' => $prochaine ? [
                'id' => $prochaine->id,
                'reference' => $prochaine->reference,
                'date' => $prochaine->date_tournee->format('d/m/Y'),
                'creneau' => substr($prochaine->heure_depart, 0, 5) . ' – ' . substr($prochaine->heure_fin, 0, 5),
                'colis_count' => $prochaine->colis_count,
            ] : null,
            'livres_aujourdhui' => $livres,
        ];
    }
}