<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\Priorite;
use App\Enums\StatutCompte;
use App\Enums\TypeLivraison;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Models\Tarif;
use App\Models\User;
use App\Models\Zone;
use App\Services\MontantCommandeService;
use App\Services\TarificationService;
use Database\Seeders\TarificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TarificationTest extends TestCase
{
    use RefreshDatabase;

    private TarificationService $moteur;

    /** La zone par défaut est créée une seule fois par test : le nom d'une zone est unique. */
    private ?Zone $zoneParDefaut = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->moteur = new TarificationService();
    }

    /** La grille de la démonstration, recréée ici pour que chaque test connaisse ses chiffres. */
    private function grille(): void
    {
        foreach ([[0, 1, 3000], [1, 3, 5000], [3, 5, 8000], [5, 10, 12000]] as [$min, $max, $prix]) {
            Tarif::create(['zone_id' => null, 'poids_min' => $min, 'poids_max' => $max, 'prix' => $prix, 'actif' => true]);
        }

        foreach ([['coef_express', '1.50'], ['coef_urgente', '1.25'], ['supplement_par_kg', '1500']] as [$cle, $valeur]) {
            Parametre::updateOrCreate(['cle' => $cle], ['valeur' => $valeur, 'description' => $cle]);
        }
    }

    private function zone(int $base = 4000, string $nom = 'Zone de test'): Zone
    {
        return Zone::create(['nom' => $nom, 'description' => 'Test', 'tarif_base' => $base, 'statut' => StatutCompte::ACTIF]);
    }

    private function calculer(array $poids, string $type = 'STANDARD', string $priorite = 'NORMALE', ?Zone $zone = null)
    {
        $zone ??= $this->zoneParDefaut ??= $this->zone();

        return $this->moteur->calculer($zone, $poids, TypeLivraison::from($type), Priorite::from($priorite));
    }

    // ---------- Tranches et bornes : P1, P2, P4 ----------

    public static function cas(): array
    {
        // Zone de base 4 000 Ar, un seul colis, livraison standard
        return [
            '0,5 kg' => [0.5, 7000],
            '1 kg : borne haute incluse' => [1.0, 7000],
            '1,01 kg : tranche suivante' => [1.01, 9000],
            '3 kg : borne haute incluse' => [3.0, 9000],
            '3,01 kg' => [3.01, 12000],
            '5 kg' => [5.0, 12000],
            '5,01 kg' => [5.01, 16000],
            '10 kg : dernière tranche' => [10.0, 16000],
            '10,2 kg : kilo entamé' => [10.2, 17500],
            '11 kg : 1 kg de supplément' => [11.0, 17500],
            '12 kg : 2 kg de supplément' => [12.0, 19000],
        ];
    }

    #[DataProvider('cas')]
    public function test_le_prix_d_un_colis_suit_les_tranches_et_le_supplement(float $poids, int $attendu): void
    {
        $this->grille();

        $this->assertSame($attendu, $this->calculer([$poids])->montant);
    }

    public function test_le_tarif_de_base_n_est_compte_qu_une_fois_par_commande(): void
    {
        $this->grille();

        // 4 000 (base, une fois) + 3 000 (0,5 kg) + 5 000 (2 kg)
        $this->assertSame(12000, $this->calculer([0.5, 2])->montant);
    }

    // ---------- Coefficients : P5 ----------

    public function test_express_et_urgente_multiplient_tout_le_sous_total(): void
    {
        $this->grille();

        $this->assertSame(9000, $this->calculer([2])->montant);
        $this->assertSame(13500, $this->calculer([2], 'EXPRESS')->montant);            // 9 000 × 1,50
        $this->assertSame(11250, $this->calculer([2], 'STANDARD', 'URGENTE')->montant); // 9 000 × 1,25
        $this->assertSame(18000, $this->calculer([0.5, 2], 'EXPRESS')->montant);        // 12 000 × 1,50
    }

    public function test_express_et_urgente_ensemble_retiennent_le_plus_eleve_sans_multiplier(): void
    {
        $this->grille();

        // 9 000 × 1,50 = 13 500 (et non 9 000 × 1,50 × 1,25)
        $devis = $this->calculer([2], 'EXPRESS', 'URGENTE');

        $this->assertSame(13500, $devis->montant);
        $this->assertSame(1.5, $devis->coefficient);
    }

    public function test_les_coefficients_viennent_des_parametres_modifiables(): void
    {
        $this->grille();
        Parametre::where('cle', 'coef_express')->update(['valeur' => '2.00']);

        $this->assertSame(18000, $this->calculer([2], 'EXPRESS')->montant);
    }

    // ---------- Tranches propres à une zone : P3 ----------

    public function test_les_tranches_propres_a_une_zone_remplacent_les_tranches_generales(): void
    {
        $this->grille();
        $zone = $this->zone(4000, 'Zone spéciale');
        Tarif::create(['zone_id' => $zone->id, 'poids_min' => 0, 'poids_max' => 10, 'prix' => 6000, 'actif' => true]);

        $this->assertSame(10000, $this->calculer([2], zone: $zone)->montant);   // 4 000 + 6 000
        $this->assertSame(13000, $this->calculer([12], zone: $zone)->montant);  // 4 000 + 6 000 + 2 kg × 1 500

        // Une autre zone continue d'utiliser la grille générale
        $this->assertSame(9000, $this->calculer([2])->montant);
    }

    // ---------- Refus : P6, P7 ----------

    public function test_un_poids_nul_ou_negatif_est_refuse(): void
    {
        $this->grille();

        foreach ([0, -1] as $poids) {
            try {
                $this->calculer([$poids]);
                $this->fail('Le poids ' . $poids . ' aurait dû être refusé.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('poids', $e->errors());
            }
        }
    }

    public function test_sans_tranche_active_le_calcul_est_refuse(): void
    {
        // Aucune tranche en base
        $this->expectException(ValidationException::class);
        $this->calculer([2]);
    }

    public function test_une_tranche_inactive_est_ignoree(): void
    {
        $this->grille();
        Tarif::where('poids_min', 0)->update(['actif' => false]);

        // 0,5 kg n'est plus couvert : refus, plutôt qu'un prix faux
        $this->expectException(ValidationException::class);
        $this->calculer([0.5]);
    }

    public function test_une_commande_sans_colis_coute_zero(): void
    {
        $this->grille();

        $devis = $this->calculer([]);

        $this->assertSame(0, $devis->montant);
        $this->assertSame([], $devis->lignes);
    }

    // ---------- Détail : la somme des lignes égale le montant ----------

    public function test_la_somme_des_lignes_du_detail_egale_le_montant(): void
    {
        $this->grille();

        foreach ([[2], [0.5, 12], [0.5, 12, 4.3]] as $poids) {
            foreach ([['STANDARD', 'NORMALE'], ['EXPRESS', 'NORMALE'], ['STANDARD', 'URGENTE'], ['EXPRESS', 'URGENTE']] as [$type, $priorite]) {
                $devis = $this->calculer($poids, $type, $priorite);

                $this->assertSame($devis->montant, array_sum(array_column($devis->lignes, 'montant')), "{$type} {$priorite}");
            }
        }

        // 4 000 + 3 000 + 12 000 + 3 000 (supplément) = 22 000 ; × 1,50 = 33 000 : le coefficient est une ligne de 11 000
        $devis = $this->calculer([0.5, 12], 'EXPRESS');
        $lignes = $devis->lignes;

        $this->assertSame(33000, $devis->montant);
        $this->assertSame(11000, end($lignes)['montant']);
    }

    // ---------- Intégration : commandes ----------

    private function commande(Zone $zone, string $type = 'STANDARD', string $priorite = 'NORMALE'): Commande
    {
        return Commande::factory()->create([
            'zone_id' => $zone->id,
            'statut' => CommandeStatut::EN_ATTENTE,
            'type_livraison' => $type,
            'priorite' => $priorite,
            'montant' => 0,
        ]);
    }

    public function test_le_montant_d_une_commande_suit_ses_colis_non_annules(): void
    {
        $this->grille();
        $service = app(MontantCommandeService::class);
        $commande = $this->commande($this->zone(), 'EXPRESS');

        Colis::factory()->create(['commande_id' => $commande->id, 'poids' => 2, 'statut' => ColisStatut::CREE]);
        Colis::factory()->create(['commande_id' => $commande->id, 'poids' => 0.5, 'statut' => ColisStatut::CREE]);
        Colis::factory()->create(['commande_id' => $commande->id, 'poids' => 9, 'statut' => ColisStatut::ANNULE]);

        $service->recalculer($commande);

        // (4 000 + 5 000 + 3 000) × 1,50 ; le colis annulé est ignoré
        $this->assertSame(18000, $commande->fresh()->montant);
    }

    public function test_un_montant_paye_ne_change_plus(): void
    {
        $this->grille();
        $zone = $this->zone();
        $commande = $this->commande($zone);
        Colis::factory()->create(['commande_id' => $commande->id, 'poids' => 2, 'statut' => ColisStatut::CREE]);

        $service = app(MontantCommandeService::class);
        $service->recalculer($commande);
        $this->assertSame(9000, $commande->fresh()->montant);

        Paiement::factory()->create(['commande_id' => $commande->id, 'montant' => 9000]);
        $zone->update(['tarif_base' => 9999]);

        $service->recalculer($commande->fresh());

        $this->assertSame(9000, $commande->fresh()->montant);
    }

    public function test_ajouter_un_colis_met_a_jour_le_montant_de_la_commande(): void
    {
        $this->grille();
        $agent = User::factory()->agent()->create();
        $commande = $this->commande($this->zone());

        $colis = ['description' => 'Documents', 'poids' => 2, 'valeur_declaree' => 0, 'fragile' => false];

        $this->actingAs($agent)->post(route('commandes.colis.store', $commande), $colis)->assertSessionHasNoErrors();
        $this->assertSame(9000, $commande->fresh()->montant);

        $this->actingAs($agent)->post(route('commandes.colis.store', $commande), [...$colis, 'poids' => 0.5])->assertSessionHasNoErrors();
        $this->assertSame(12000, $commande->fresh()->montant);
    }

    public function test_changer_de_zone_ou_de_type_recalcule_le_montant(): void
    {
        $this->grille();
        $agent = User::factory()->agent()->create();
        $petite = $this->zone(2000, 'Zone proche');
        $grande = $this->zone(5000, 'Zone éloignée');
        $commande = $this->commande($petite);
        Colis::factory()->create(['commande_id' => $commande->id, 'poids' => 2, 'statut' => ColisStatut::CREE]);
        app(MontantCommandeService::class)->recalculer($commande);
        $this->assertSame(7000, $commande->fresh()->montant); // 2 000 + 5 000

        $this->actingAs($agent)
            ->put(route('commandes.update', $commande), [
                'zone_id' => $grande->id,
                'adresse_depart' => 'Agence, Analakely',
                'adresse_destination' => '5 rue Rakoto, Ivandry',
                'type_livraison' => 'EXPRESS',
                'priorite' => 'NORMALE',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(15000, $commande->fresh()->montant); // (5 000 + 5 000) × 1,50
    }

    // ---------- Données de démonstration ----------

    public function test_le_seeder_cree_les_six_arrondissements_et_la_grille(): void
    {
        $this->seed(TarificationSeeder::class);

        $zones = Zone::orderBy('id')->get();

        $this->assertSame(
            ['1er arrondissement', '2e arrondissement', '3e arrondissement', '4e arrondissement', '5e arrondissement', '6e arrondissement'],
            $zones->pluck('nom')->all()
        );
        $this->assertSame([2000, 3000, 3000, 4000, 4000, 5000], $zones->pluck('tarif_base')->all());
        $this->assertTrue($zones->every(fn (Zone $z) => $z->statut === StatutCompte::ACTIF));
        $this->assertSame(0, Zone::where('nom', 'like', 'Zone %')->count());
        $this->assertSame(4, Tarif::whereNull('zone_id')->where('actif', true)->count());

        // Bout en bout avec les données de démonstration : 4e arrondissement, 2 kg, standard
        $devis = $this->moteur->calculer($zones[3], [2], TypeLivraison::from('STANDARD'), Priorite::from('NORMALE'));
        $this->assertSame(9000, $devis->montant);
    }
}