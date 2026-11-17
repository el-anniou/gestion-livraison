<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Tournee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApercuOperationnelTest extends TestCase
{
    use RefreshDatabase;

    private function operations(User $user, array $requete = []): ?array
    {
        return $this->actingAs($user)->get(route('dashboard', $requete))->viewData('page')['props']['operations'];
    }

    // ---------- Flux des commandes ----------

    public function test_le_flux_compte_les_commandes_par_etape(): void
    {
        $agent = User::factory()->agent()->create();

        foreach ([CommandeStatut::EN_ATTENTE => 2, CommandeStatut::CONFIRMEE => 1, CommandeStatut::EN_PREPARATION => 3, CommandeStatut::EN_LIVRAISON => 1] as $statut => $nombre) {
            // (les clés d'une table PHP ne peuvent pas être des Enum : voir la boucle ci-dessous)
        }

        $repartition = [
            ['EN_ATTENTE', 2], ['CONFIRMEE', 1], ['EN_PREPARATION', 3], ['EN_LIVRAISON', 1],
        ];

        foreach ($repartition as [$statut, $nombre]) {
            Commande::factory()->count($nombre)->create(['statut' => CommandeStatut::from($statut), 'date_commande' => now()->subDays(40)]);
        }

        Commande::factory()->create(['statut' => CommandeStatut::ANNULEE]);

        $pipeline = collect($this->operations($agent)['pipeline'])->keyBy('statut');

        $this->assertSame(
            ['EN_ATTENTE', 'CONFIRMEE', 'EN_PREPARATION', 'EN_LIVRAISON', 'LIVREE'],
            $pipeline->keys()->all()
        );

        // Les quatre premières étapes comptent toutes les commandes en cours, quelle que soit leur date
        $this->assertSame(2, $pipeline['EN_ATTENTE']['nombre']);
        $this->assertSame(1, $pipeline['CONFIRMEE']['nombre']);
        $this->assertSame(3, $pipeline['EN_PREPARATION']['nombre']);
        $this->assertSame(1, $pipeline['EN_LIVRAISON']['nombre']);
        $this->assertSame(0, $pipeline['LIVREE']['nombre']);
    }

    public function test_les_commandes_livrees_ne_comptent_que_sur_la_periode(): void
    {
        $agent = User::factory()->agent()->create();

        Commande::factory()->count(2)->create(['statut' => CommandeStatut::LIVREE, 'date_commande' => now()->subDays(2)]);
        Commande::factory()->create(['statut' => CommandeStatut::LIVREE, 'date_commande' => now()->subDays(20)]);

        $livrees = fn (array $requete) => collect($this->operations($agent, $requete)['pipeline'])->firstWhere('statut', 'LIVREE')['nombre'];

        $this->assertSame(2, $livrees([]));
        $this->assertSame(2, $livrees(['periode' => 7]));
        $this->assertSame(3, $livrees(['periode' => 30]));
    }

    public function test_chaque_etape_mene_a_la_liste_filtree_correspondante(): void
    {
        $pipeline = collect($this->operations(User::factory()->agent()->create())['pipeline'])->keyBy('statut');

        $this->assertStringContainsString('a_traiter=1', $pipeline['EN_ATTENTE']['url']);
        $this->assertStringContainsString('statut=CONFIRMEE', $pipeline['CONFIRMEE']['url']);
        $this->assertStringContainsString('statut=EN_LIVRAISON', $pipeline['EN_LIVRAISON']['url']);
        $this->assertStringContainsString('statut=LIVREE', $pipeline['LIVREE']['url']);
    }

    // ---------- Aujourd'hui ----------

    public function test_la_journee_compte_les_colis_des_tournees_du_jour(): void
    {
        $agent = User::factory()->agent()->create();

        $enCours = Tournee::factory()->create(['statut' => TourneeStatut::EN_COURS, 'date_tournee' => today()->toDateString()]);
        foreach ([ColisStatut::LIVRE, ColisStatut::ECHEC_LIVRAISON, ColisStatut::EN_LIVRAISON] as $i => $statut) {
            $enCours->colis()->attach(Colis::factory()->statut($statut)->create()->id, ['ordre' => $i + 1]);
        }

        $planifiee = Tournee::factory()->create(['statut' => TourneeStatut::PLANIFIEE, 'date_tournee' => today()->toDateString()]);
        $planifiee->colis()->attach(Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create()->id, ['ordre' => 1]);

        // Ne comptent pas : une tournée annulée, et une tournée d'un autre jour
        $annulee = Tournee::factory()->create(['statut' => TourneeStatut::ANNULEE, 'date_tournee' => today()->toDateString()]);
        $annulee->colis()->attach(Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create()->id, ['ordre' => 1]);

        $demain = Tournee::factory()->create(['statut' => TourneeStatut::PLANIFIEE, 'date_tournee' => today()->addDay()->toDateString()]);
        $demain->colis()->attach(Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create()->id, ['ordre' => 1]);

        $jour = $this->operations($agent)['aujourdhui'];

        $this->assertSame(
            ['total' => 4, 'livres' => 1, 'echecs' => 1, 'en_livraison' => 1, 'a_venir' => 1, 'tournees' => 2],
            collect($jour)->only(['total', 'livres', 'echecs', 'en_livraison', 'a_venir', 'tournees'])->all()
        );
    }

    public function test_une_journee_sans_tournee_est_vide(): void
    {
        $jour = $this->operations(User::factory()->agent()->create())['aujourdhui'];

        $this->assertSame(0, $jour['total']);
        $this->assertSame(0, $jour['tournees']);
    }

    // ---------- Équipe ----------

    public function test_l_equipe_range_les_livreurs_par_etat(): void
    {
        $agent = User::factory()->agent()->create();

        $enTournee = Livreur::factory()->create();
        Tournee::factory()->create(['livreur_id' => $enTournee->id, 'statut' => TourneeStatut::EN_COURS, 'date_tournee' => today()->toDateString()]);

        Livreur::factory()->count(2)->create();           // disponibles
        Livreur::factory()->indisponible()->create();
        Livreur::factory()->inactif()->create();          // n'apparaît pas

        $supprime = Livreur::factory()->create();         // compte supprimé : n'apparaît pas
        $supprime->user->forceFill(['supprime_le' => now()])->save();

        $equipe = $this->operations($agent)['equipe'];

        $this->assertSame(1, $equipe['en_tournee']);
        $this->assertSame(2, $equipe['disponibles']);
        $this->assertSame(1, $equipe['indisponibles']);
        $this->assertSame(4, $equipe['total']);

        // En tournée d'abord, puis disponibles, puis indisponibles
        $this->assertSame(
            ['en_tournee', 'disponible', 'disponible', 'indisponible'],
            array_column($equipe['membres'], 'etat')
        );
        $this->assertNotNull($equipe['membres'][0]['tournee']);
    }

    // ---------- Qui reçoit quoi ----------

    public function test_seul_le_personnel_recoit_cet_apercu(): void
    {
        foreach (['administrateur', 'agent'] as $role) {
            $this->assertIsArray($this->operations(User::factory()->{$role}()->create()));
        }

        foreach (['client', 'livreur'] as $role) {
            $this->assertNull($this->operations(User::factory()->{$role}()->create()));
        }
    }
}