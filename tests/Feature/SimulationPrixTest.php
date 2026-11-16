<?php

namespace Tests\Feature;

use App\Enums\StatutCompte;
use App\Models\Client;
use App\Models\Tarif;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AvecGrilleTarifaireOptionnelle;
use Tests\TestCase;

class SimulationPrixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([[0, 1, 3000], [1, 3, 5000], [3, 5, 8000], [5, 10, 12000]] as [$min, $max, $prix]) {
            Tarif::create(['zone_id' => null, 'poids_min' => $min, 'poids_max' => $max, 'prix' => $prix, 'actif' => true]);
        }
    }

    private function zone(int $base = 4000, StatutCompte $statut = StatutCompte::ACTIF): Zone
    {
        return Zone::create(['nom' => '4e arrondissement', 'description' => 'Quartiers', 'tarif_base' => $base, 'statut' => $statut]);
    }

    private function simuler(User $acteur, Zone $zone, array $poids, string $type = 'STANDARD', string $priorite = 'NORMALE')
    {
        return $this->actingAs($acteur)->getJson(route('grille.simulation', [
            'zone_id' => $zone->id,
            'type_livraison' => $type,
            'priorite' => $priorite,
            'poids' => $poids,
        ]));
    }

    public function test_le_client_obtient_le_prix_calcule_par_le_moteur(): void
    {
        $zone = $this->zone();
        $client = Client::factory()->create()->user;

        $reponse = $this->simuler($client, $zone, [2])->assertOk();

        // 4 000 (base de la zone) + 5 000 (tranche de 1 à 3 kg)
        $this->assertSame(9000, $reponse->json('montant'));
        $this->assertSame(9000, array_sum(array_column($reponse->json('lignes'), 'montant')));

        $this->assertSame(13500, $this->simuler($client, $zone, [2], 'EXPRESS')->json('montant'));
        $this->assertSame(11250, $this->simuler($client, $zone, [2], 'STANDARD', 'URGENTE')->json('montant'));
    }

    public function test_le_personnel_peut_aussi_simuler_mais_pas_le_livreur(): void
    {
        $zone = $this->zone();

        foreach (['administrateur', 'agent'] as $role) {
            $this->simuler(User::factory()->{$role}()->create(), $zone, [2])->assertOk();
        }

        $this->simuler(User::factory()->livreur()->create(), $zone, [2])->assertForbidden();

        auth()->logout();
        $this->getJson(route('grille.simulation'))->assertUnauthorized();
    }

    public function test_la_simulation_refuse_les_donnees_invalides(): void
    {
        $zone = $this->zone();
        $inactive = Zone::create(['nom' => 'Zone fermée', 'description' => '', 'tarif_base' => 3000, 'statut' => StatutCompte::INACTIF]);
        $client = Client::factory()->create()->user;

        $this->simuler($client, $zone, [0])->assertJsonValidationErrors('poids.0');
        $this->simuler($client, $zone, [-2])->assertJsonValidationErrors('poids.0');
        $this->simuler($client, $inactive, [2])->assertJsonValidationErrors('zone_id');
        $this->simuler($client, $zone, [2], 'INCONNU')->assertJsonValidationErrors('type_livraison');

        $this->actingAs($client)->getJson(route('grille.simulation', ['zone_id' => $zone->id, 'type_livraison' => 'STANDARD', 'priorite' => 'NORMALE']))
            ->assertJsonValidationErrors('poids');
    }

    public function test_sans_tranche_adaptee_la_simulation_explique_le_refus(): void
    {
        $zone = $this->zone();
        Tarif::query()->delete();

        $this->simuler(Client::factory()->create()->user, $zone, [2])->assertJsonValidationErrors('poids');
    }
}