<?php

namespace Database\Seeders;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\IssueLivraison;
use App\Enums\PaiementStatut;
use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Enums\StatutLivreur;
use App\Enums\TourneeStatut;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\HistoriqueStatut;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\Paiement;
use App\Models\Tournee;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OperationsSeeder extends Seeder
{
    /** Cycle normal d'un colis, du premier au dernier statut. */
    private const CYCLE = [
        ColisStatut::CREE,
        ColisStatut::PRIS_EN_CHARGE,
        ColisStatut::EN_TRANSIT,
        ColisStatut::ARRIVE_AGENCE,
        ColisStatut::EN_LIVRAISON,
        ColisStatut::LIVRE,
    ];

    private Collection $clients;
    private Collection $zones;
    private Collection $livreursActifs;
    private Collection $tousLesLivreurs;
    private User $agent;

    public function run(): void
    {
        $this->clients = Client::where('statut', StatutCompte::ACTIF->value)->get();
        $this->zones = Zone::all();
        $this->tousLesLivreurs = Livreur::orderBy('id')->get()->values();
        $this->livreursActifs = Livreur::where('statut', StatutLivreur::ACTIF->value)->orderBy('id')->get()->values();
        $this->agent = User::where('role', Role::AGENT->value)->orderBy('id')->firstOrFail();

        // 1. Commandes sans tournée
        for ($i = 0; $i < 5; $i++) {
            // Les trois premières viennent d'être saisies par un client : l'agent n'a pas encore enregistré leurs colis
            $this->commande(CommandeStatut::EN_ATTENTE, ColisStatut::CREE, now()->subDays(rand(0, 3)), nbColis: $i < 3 ? 0 : null);
        }
        for ($i = 0; $i < 4; $i++) {
            $this->commande(CommandeStatut::CONFIRMEE, ColisStatut::CREE, now()->subDays(rand(1, 4)));
        }
        for ($i = 0; $i < 3; $i++) {
            $statutColis = Arr::random([ColisStatut::PRIS_EN_CHARGE, ColisStatut::EN_TRANSIT, ColisStatut::ARRIVE_AGENCE]);
            $this->commande(CommandeStatut::EN_PREPARATION, $statutColis, now()->subDays(rand(5, 15)));
        }
        for ($i = 0; $i < 3; $i++) {
            $this->commande(CommandeStatut::ANNULEE, ColisStatut::ANNULE, now()->subDays(rand(5, 30)));
        }

        // 2. Tournée planifiée pour demain : colis arrivés à l'agence et déjà affectés
        $this->tournee(
            $this->livreursActifs[2], TourneeStatut::PLANIFIEE, now()->addDay(), ['08:00:00', '12:00:00'],
            2, CommandeStatut::EN_PREPARATION, ColisStatut::ARRIVE_AGENCE
        );

        // 3. Deux tournées en cours aujourd'hui, avec des créneaux qui ne se chevauchent pas (RM10)
        $this->tournee(
            $this->livreursActifs[0], TourneeStatut::EN_COURS, now(), ['08:00:00', '12:00:00'],
            2, CommandeStatut::EN_LIVRAISON, ColisStatut::EN_LIVRAISON
        );
        $this->tournee(
            $this->livreursActifs[1], TourneeStatut::EN_COURS, now(), ['13:00:00', '17:00:00'],
            2, CommandeStatut::EN_LIVRAISON, ColisStatut::EN_LIVRAISON
        );

        // 4. Une tournée d'hier avec des échecs de livraison
        $this->tournee(
            $this->livreursActifs[3], TourneeStatut::TERMINEE, now()->subDay(), ['08:00:00', '12:00:00'],
            3, CommandeStatut::EN_LIVRAISON, ColisStatut::ECHEC_LIVRAISON, IssueLivraison::ECHEC
        );

        // 5. Huit tournées terminées dans le passé : 16 commandes livrées et payées
        foreach (range(0, 7) as $i) {
            $livreur = $this->tousLesLivreurs[$i % $this->tousLesLivreurs->count()];
            $this->tournee(
                $livreur, TourneeStatut::TERMINEE, now()->subDays(3 + $i * 4), ['08:00:00', '12:00:00'],
                2, CommandeStatut::LIVREE, ColisStatut::LIVRE, IssueLivraison::SUCCES, true
            );
        }
    }

    /** Crée une tournée, ses commandes et leurs colis, avec livraisons et paiements éventuels. */
    private function tournee(
        Livreur $livreur,
        TourneeStatut $statut,
        Carbon $date,
        array $creneau,
        int $nbCommandes,
        CommandeStatut $statutCommande,
        ColisStatut $statutColis,
        ?IssueLivraison $issue = null,
        bool $payer = false,
    ): void {
        $tournee = Tournee::factory()->create([
            'livreur_id' => $livreur->id,
            'cree_par' => $this->agent->id,
            'date_tournee' => $date->toDateString(),
            'heure_depart' => $creneau[0],
            'heure_fin' => $creneau[1],
            'statut' => $statut,
        ]);

        $ordre = 1;

        for ($i = 0; $i < $nbCommandes; $i++) {
            $dateCommande = $date->copy()->subDays(rand(2, 4))->setTime(9, 0);
            $commande = $this->commande($statutCommande, $statutColis, $dateCommande, $livreur, $date->copy()->setTime(10, 0));

            foreach ($commande->colis as $colis) {
                $tournee->colis()->attach($colis->id, ['ordre' => $ordre++]);

                if ($issue === IssueLivraison::SUCCES) {
                    Livraison::factory()->create([
                        'colis_id' => $colis->id,
                        'tournee_id' => $tournee->id,
                        'date_heure' => $date->copy()->setTime(10, rand(0, 59)),
                    ]);
                } elseif ($issue === IssueLivraison::ECHEC) {
                    Livraison::factory()->echec()->create([
                        'colis_id' => $colis->id,
                        'tournee_id' => $tournee->id,
                        'date_heure' => $date->copy()->setTime(10, rand(0, 59)),
                    ]);
                }
            }

            if ($payer) {
                Paiement::factory()->create([
                    'commande_id' => $commande->id,
                    'saisi_par' => $livreur->user_id,
                    'montant' => $commande->montant,   // RM07 : égal au montant de la commande
                    'date_paiement' => $date->copy()->setTime(10, 30),
                    'statut' => PaiementStatut::PAYE,
                ]);
            }
        }
    }

    /** Crée une commande de 1 à 4 colis, tous au même statut, avec leur historique. */
    private function commande(
        CommandeStatut $statut,
        ColisStatut $statutColis,
        Carbon $date,
        ?Livreur $livreur = null,
        ?Carbon $fin = null,
        ?int $nbColis = null,
    ): Commande {
        $client = $this->clients->random();

        $commande = Commande::factory()->create([
            'client_id' => $client->id,
            'zone_id' => $this->zones->random()->id,
            // Une commande en attente a été saisie par le client lui-même, les autres par l'agent
            'cree_par' => $statut === CommandeStatut::EN_ATTENTE ? $client->user_id : $this->agent->id,
            'date_commande' => $date,
            'statut' => $statut,
        ...($nbColis === 0 ? ['montant' => 0] : []),
        ]);

        for ($i = 0; $i < ($nbColis ?? rand(1, 4)); $i++) {
            $colis = Colis::factory()->create(['commande_id' => $commande->id, 'statut' => $statutColis]);
            $this->historique($colis, $commande, $livreur, $fin);
        }

        return $commande->load('colis');
    }

    /** Écrit l'historique (RM06) du premier statut jusqu'au statut actuel du colis. */
    private function historique(Colis $colis, Commande $commande, ?Livreur $livreur, ?Carbon $fin): void
    {
        $chemin = $this->chemin($colis->statut);
        $debut = $fin
            ? $fin->copy()->subHours(8 * (count($chemin) - 1))
            : $commande->date_commande->copy();

        foreach ($chemin as $i => $statut) {
            // Le livreur agit à partir de la mise en livraison ; la création vient de l'auteur de la commande
            $auteur = match (true) {
                $i === 0 => $commande->cree_par,
                $livreur !== null && in_array($statut, [ColisStatut::EN_LIVRAISON, ColisStatut::LIVRE, ColisStatut::ECHEC_LIVRAISON], true) => $livreur->user_id,
                default => $this->agent->id,
            };

            (new HistoriqueStatut)->forceFill([
                'colis_id' => $colis->id,
                'user_id' => $auteur,
                'ancien_statut' => $i === 0 ? null : $chemin[$i - 1],
                'nouveau_statut' => $statut,
                'created_at' => $debut->copy()->addHours(8 * $i),
            ])->save();
        }
    }

    /** Suite de statuts que le colis a traversés pour arriver à son statut final. */
    private function chemin(ColisStatut $final): array
    {
        return match ($final) {
            ColisStatut::ANNULE => [ColisStatut::CREE, ColisStatut::ANNULE],
            ColisStatut::ECHEC_LIVRAISON => [...array_slice(self::CYCLE, 0, 5), ColisStatut::ECHEC_LIVRAISON],
            default => array_slice(self::CYCLE, 0, array_search($final, self::CYCLE, true) + 1),
        };
    }
}