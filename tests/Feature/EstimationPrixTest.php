<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\StatutCompte;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Tarif;
use App\Models\User;
use App\Models\Zone;
use App\Services\MontantCommandeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AvecGrilleTarifaire;
use Tests\TestCase;

class EstimationPrixTest extends TestCase
{
    use RefreshDatabase;
    use AvecGrilleTarifaire;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->agent = User::factory()->agent()->create();
    }

    private function zone(int $base = 4000, string $nom = '4e arrondissement', StatutCompte $statut = StatutCompte::ACTIF): Zone
    {
        return Zone::create(['nom' => $nom, 'description' => 'Quartiers de test', 'tarif_base' => $base, 'statut' => $statut]);
    }

    private function estimer(Zone $zone, array $poids, string $type = 'STANDARD', string $priorite = 'NORMALE', ?User $acteur = null)
    {
        return $this->actingAs($acteur ?? $this->agent)->getJson(route('commandes.estimation', [
            'zone_id' => $zone->id,
            'type_livraison' => $type,
            'priorite' => $priorite,
            'poids' => $poids,
        ]));
    }

    // ---------- L'estimation : E1, E2 ----------

    public function test_le_personnel_obtient_l_estimation_detaillee(): void
    {
        $zone = $this->zone();

        $reponse = $this->estimer($zone, [2])->assertOk();

        // 4 000 (base de la zone) + 5 000 (tranche de 1 à 3 kg)
        $this->assertSame(9000, $reponse->json('montant'));
        $this->assertSame(1, $reponse->json('coefficient'));
        $this->assertCount(2, $reponse->json('lignes'));
        $this->assertSame(9000, array_sum(array_column($reponse->json('lignes'), 'montant')));
    }

    public function test_l_estimation_applique_le_coefficient_et_somme_plusieurs_colis(): void
    {
        $zone = $this->zone();

        $reponse = $this->estimer($zone, [0.5, 2], 'EXPRESS')->assertOk();

        // (4 000 + 3 000 + 5 000) × 1,50
        $this->assertSame(18000, $reponse->json('montant'));
        $this->assertSame(1.5, $reponse->json('coefficient'));

        $lignes = $reponse->json('lignes');
        $this->assertSame(6000, end($lignes)['montant']);
        $this->assertSame(18000, array_sum(array_column($lignes, 'montant')));
    }

    public function test_l_estimation_est_identique_au_montant_enregistre(): void
    {
        $zone = $this->zone();
        $commande = Commande::factory()->create([
            'zone_id' => $zone->id, 'statut' => CommandeStatut::EN_ATTENTE,
            'type_livraison' => 'EXPRESS', 'priorite' => 'URGENTE', 'montant' => 0,
        ]);
        Colis::factory()->create(['commande_id' => $commande->id, 'poids' => 12, 'statut' => ColisStatut::CREE]);
        app(MontantCommandeService::class)->recalculer($commande);

        $estimation = $this->estimer($zone, [12], 'EXPRESS', 'URGENTE')->assertOk()->json('montant');

        $this->assertSame($commande->fresh()->montant, $estimation);
    }

    // ---------- Validation et accès : E1 ----------

    public function test_l_estimation_refuse_les_donnees_invalides(): void
    {
        $zone = $this->zone();
        $inactive = $this->zone(3000, '2e arrondissement', StatutCompte::INACTIF);

        $this->actingAs($this->agent)->getJson(route('commandes.estimation', ['type_livraison' => 'STANDARD', 'priorite' => 'NORMALE', 'poids' => [2]]))
            ->assertJsonValidationErrors('zone_id');

        $this->estimer($zone, [0])->assertJsonValidationErrors('poids.0');
        $this->estimer($zone, [-3])->assertJsonValidationErrors('poids.0');
        $this->estimer($inactive, [2])->assertJsonValidationErrors('zone_id');
        $this->estimer($zone, [2], 'INCONNU')->assertJsonValidationErrors('type_livraison');

        $this->actingAs($this->agent)->getJson(route('commandes.estimation', ['zone_id' => $zone->id, 'type_livraison' => 'STANDARD', 'priorite' => 'NORMALE']))
            ->assertJsonValidationErrors('poids');
    }

    public function test_sans_tranche_adaptee_l_estimation_explique_le_refus(): void
    {
        $zone = $this->zone();
        Tarif::query()->delete();

        $this->estimer($zone, [2])->assertJsonValidationErrors('poids');
    }

    public function test_l_estimation_est_reservee_au_personnel(): void
    {
        $zone = $this->zone();

        foreach (['client', 'livreur'] as $role) {
            $this->estimer($zone, [2], acteur: User::factory()->{$role}()->create())->assertForbidden();
        }

        auth()->logout();
        $this->getJson(route('commandes.estimation', ['zone_id' => $zone->id]))->assertUnauthorized();
    }

    // ---------- Les quartiers sous la liste des zones ----------

    public function test_le_formulaire_propose_les_quartiers_de_chaque_zone(): void
    {
        $this->zone();

        $props = $this->actingAs($this->agent)->get(route('commandes.create'))->viewData('page')['props'];

        $this->assertSame('Quartiers de test', $props['zones'][0]['description']);
    }

    // ---------- Détail sur la fiche de commande : E4, E5 ----------

    private function commandeAvecColis(Zone $zone): Commande
    {
        $commande = Commande::factory()->create([
            'zone_id' => $zone->id, 'statut' => CommandeStatut::EN_ATTENTE,
            'type_livraison' => 'STANDARD', 'priorite' => 'NORMALE', 'montant' => 0,
        ]);
        Colis::factory()->create(['commande_id' => $commande->id, 'poids' => 2, 'statut' => ColisStatut::CREE]);
        app(MontantCommandeService::class)->recalculer($commande);

        return $commande->fresh();
    }

    public function test_la_fiche_de_commande_donne_le_detail_du_calcul_au_personnel_seulement(): void
    {
        $commande = $this->commandeAvecColis($this->zone());

        $props = $this->actingAs($this->agent)->get(route('commandes.show', $commande))->viewData('page')['props'];

        $this->assertSame(9000, $props['commande']['montant']);
        $this->assertSame(9000, array_sum(array_column($props['detail']['lignes'], 'montant')));

        $propsClient = $this->actingAs($commande->client->user)->get(route('commandes.show', $commande))->viewData('page')['props'];
        $this->assertNull($propsClient['detail']);
        $this->assertSame(9000, $propsClient['commande']['montant']);
    }

    public function test_le_detail_disparait_si_le_montant_fige_ne_correspond_plus_a_la_grille(): void
    {
        $commande = $this->commandeAvecColis($this->zone());
        Paiement::factory()->create(['commande_id' => $commande->id, 'montant' => 9000]);

        // La grille change après le paiement : le montant reste figé à 9 000, mais le calcul donnerait 10 000
        Tarif::where('poids_min', 1)->update(['prix' => 6000]);

        $props = $this->actingAs($this->agent)->get(route('commandes.show', $commande))->viewData('page')['props'];

        $this->assertSame(9000, $props['commande']['montant']);
        $this->assertNull($props['detail']);
    }

    public function test_une_commande_sans_colis_n_a_pas_de_detail(): void
    {
        $commande = Commande::factory()->create([
            'zone_id' => $this->zone()->id, 'statut' => CommandeStatut::EN_ATTENTE, 'montant' => 0,
        ]);

        $props = $this->actingAs($this->agent)->get(route('commandes.show', $commande))->viewData('page')['props'];

        $this->assertNull($props['detail']);
    }
}