<?php

namespace Tests\Feature;

use App\Enums\StatutCompte;
use App\Models\Client;
use App\Models\Parametre;
use App\Models\Tarif;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AvecGrilleTarifaire;
use Tests\TestCase;

class GrilleTarifaireTest extends TestCase
{
    use RefreshDatabase;
    use AvecGrilleTarifaire;

    private function zone(string $nom, int $base, string $description = 'Quartiers', StatutCompte $statut = StatutCompte::ACTIF): Zone
    {
        return Zone::create(['nom' => $nom, 'description' => $description, 'tarif_base' => $base, 'statut' => $statut]);
    }

    private function grille(?User $acteur = null): array
    {
        return $this->actingAs($acteur ?? User::factory()->agent()->create())->get(route('grille.index'))->viewData('page')['props'];
    }

    // ---------- G1 : qui peut consulter ----------

    public function test_la_grille_est_visible_par_le_personnel_et_les_clients_pas_par_les_livreurs(): void
    {
        foreach (['administrateur', 'agent', 'client'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())->get(route('grille.index'))->assertOk();
        }

        $this->actingAs(User::factory()->livreur()->create())->get(route('grille.index'))->assertForbidden();

        auth()->logout();
        $this->get(route('grille.index'))->assertRedirect(route('login'));
    }

    // ---------- G2 : les zones ----------

    public function test_la_grille_liste_les_zones_actives_de_la_moins_chere_a_la_plus_chere(): void
    {
        $this->zone('4e arrondissement', 4000, 'Anosibe, Anosizato');
        $this->zone('1er arrondissement', 2000, 'Analakely, Isotry');
        $this->zone('Zone fermée', 9000, 'Cachée', StatutCompte::INACTIF);

        $zones = $this->grille()['zones'];

        $this->assertSame(['1er arrondissement', '4e arrondissement'], collect($zones)->pluck('nom')->all());
        $this->assertSame(2000, $zones[0]['tarif_base']);
        $this->assertSame('Analakely, Isotry', $zones[0]['description']);
    }

    public function test_un_client_voit_la_meme_grille_que_le_personnel(): void
    {
        $this->zone('1er arrondissement', 2000);

        // Seules les données de la grille se comparent : les autres propriétés (utilisateur connecté...) diffèrent d'un compte à l'autre
        $grille = fn (array $props) => \Illuminate\Support\Arr::only($props, ['zones', 'tranches', 'regles', 'exemple']);

        $this->assertEquals($grille($this->grille()), $grille($this->grille(Client::factory()->create()->user)));
    }

    public function test_les_tranches_et_les_regles_viennent_de_la_configuration(): void
    {
        foreach ([['coef_express', '1.60'], ['coef_urgente', '1.30'], ['supplement_par_kg', '2000'], ['delai_standard_heures', '48'], ['delai_express_heures', '12']] as [$cle, $valeur]) {
            Parametre::updateOrCreate(['cle' => $cle], ['valeur' => $valeur, 'description' => $cle]);
        }

        $props = $this->grille();

        $this->assertCount(4, $props['tranches']);
        $this->assertEquals([0, 1, 3000], [$props['tranches'][0]['min'], $props['tranches'][0]['max'], $props['tranches'][0]['prix']]);

        $this->assertEquals(1.6, $props['regles']['coef_express']);
        $this->assertEquals(1.3, $props['regles']['coef_urgente']);
        $this->assertSame(2000, $props['regles']['supplement_par_kg']);
        $this->assertEquals(10, $props['regles']['seuil_supplement']); // borne haute de la dernière tranche
        $this->assertSame(48, $props['regles']['delai_standard_heures']);
        $this->assertSame(12, $props['regles']['delai_express_heures']);
    }

    // ---------- G3 : les exemples viennent du moteur ----------

    public function test_les_exemples_de_prix_sont_ceux_du_moteur_de_calcul(): void
    {
        $this->zone('4e arrondissement', 4000);

        $zone = $this->grille()['zones'][0];

        // Colis de 2 kg : base 4 000 + tranche de 1 à 3 kg (5 000), puis × 1,50 en express
        $this->assertSame(9000, $zone['exemple_standard']);
        $this->assertSame(13500, $zone['exemple_express']);
    }

    public function test_l_exemple_complet_utilise_la_zone_la_moins_chere(): void
    {
        $this->zone('4e arrondissement', 4000);
        $this->zone('1er arrondissement', 2000);

        $exemple = $this->grille()['exemple'];

        // Colis de 0,5 kg et de 2 kg : 2 000 (base) + 3 000 + 5 000
        $this->assertSame('1er arrondissement', $exemple['zone']);
        $this->assertSame(10000, $exemple['montant']);
        $this->assertSame(10000, array_sum(array_column($exemple['lignes'], 'montant')));
    }

    // ---------- G4 : tranches propres à une zone ----------

    public function test_une_zone_avec_ses_propres_tranches_les_affiche_et_les_utilise(): void
    {
        $zone = $this->zone('Zone spéciale', 4000);
        Tarif::create(['zone_id' => $zone->id, 'poids_min' => 0, 'poids_max' => 10, 'prix' => 6000, 'actif' => true]);

        $props = $this->grille();

        $this->assertCount(1, $props['zones'][0]['tranches_propres']);
        $this->assertSame(6000, $props['zones'][0]['tranches_propres'][0]['prix']);
        $this->assertSame(10000, $props['zones'][0]['exemple_standard']); // 4 000 + 6 000

        // Les tranches générales restent celles de la grille commune
        $this->assertCount(4, $props['tranches']);
    }

    // ---------- La page tient sans données ----------

    public function test_la_page_s_affiche_sans_zone_ni_tranche(): void
    {
        Tarif::query()->delete();

        $props = $this->grille();

        $this->assertSame([], $props['zones']);
        $this->assertSame([], $props['tranches']);
        $this->assertNull($props['regles']['seuil_supplement']);
        $this->assertNull($props['exemple']);
    }

    public function test_une_zone_sans_tranche_s_affiche_sans_exemple(): void
    {
        $this->zone('1er arrondissement', 2000);
        Tarif::query()->delete();

        $zone = $this->grille()['zones'][0];

        $this->assertNull($zone['exemple_standard']);
        $this->assertNull($zone['exemple_express']);
        $this->assertSame(2000, $zone['tarif_base']);
    }

    // ---------- Formulaires de commande : le tarif de base des zones ----------

    public function test_les_formulaires_de_commande_donnent_le_tarif_de_base_de_chaque_zone(): void
    {
        $this->zone('1er arrondissement', 2000, 'Analakely');

        $client = Client::factory()->create()->user;
        $agent = User::factory()->agent()->create();

        foreach ([$client, $agent] as $acteur) {
            $zones = $this->actingAs($acteur)->get(route('commandes.create'))->viewData('page')['props']['zones'];

            $this->assertSame(2000, (int) $zones[0]['tarif_base']);
            $this->assertSame('Analakely', $zones[0]['description']);
        }
    }
}