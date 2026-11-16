<?php

namespace Tests\Feature;

use App\Models\Tarif;
use App\Models\User;
use App\Models\Zone;
use Database\Seeders\TarificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_invite_est_redirige_vers_la_connexion(): void
    {
        $this->get(route('admin.zones.index'))->assertRedirect('/login');
    }

    public function test_les_autres_roles_n_ont_pas_acces_a_l_administration(): void
    {
        foreach (['agent', 'livreur', 'client'] as $role) {
            $utilisateur = User::factory()->{$role}()->create();

            $this->actingAs($utilisateur)->get(route('admin.zones.index'))->assertForbidden();
            $this->actingAs($utilisateur)->get(route('admin.tarifs.index'))->assertForbidden();
            $this->actingAs($utilisateur)->get(route('admin.parametres.edit'))->assertForbidden();
        }
    }

    public function test_l_administrateur_voit_la_liste_des_zones(): void
    {
        Zone::factory()->count(3)->create();

        $this->actingAs(User::factory()->administrateur()->create())
            ->get(route('admin.zones.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Zones/Index')
                ->has('zones.data', 3));
    }

    public function test_l_administrateur_peut_creer_une_zone(): void
    {
        $this->actingAs(User::factory()->administrateur()->create())
            ->post(route('admin.zones.store'), [
                'nom' => 'Zone E',
                'description' => 'Zone de test',
                'tarif_base' => 6000,
                'statut' => 'ACTIF',
            ])
            ->assertRedirect(route('admin.zones.index'));

        $this->assertDatabaseHas('zones', ['nom' => 'Zone E', 'tarif_base' => 6000]);
    }

    public function test_deux_zones_ne_peuvent_pas_avoir_le_meme_nom(): void
    {
        Zone::factory()->create(['nom' => 'Zone A']);

        $this->actingAs(User::factory()->administrateur()->create())
            ->post(route('admin.zones.store'), [
                'nom' => 'Zone A', 'tarif_base' => 1000, 'statut' => 'ACTIF',
            ])
            ->assertSessionHasErrors('nom');
    }

    public function test_une_tranche_qui_chevauche_une_tranche_active_est_refusee(): void
    {
        Tarif::factory()->tranche(0, 1, 3000)->create();
        $admin = User::factory()->administrateur()->create();

        // Chevauchement : refusé
        $this->actingAs($admin)
            ->post(route('admin.tarifs.store'), [
                'zone_id' => null, 'poids_min' => 0.5, 'poids_max' => 2, 'prix' => 4000, 'actif' => true,
            ])
            ->assertSessionHasErrors('poids_min');

        // Tranche contiguë (1 exclu, 3 inclus) : acceptée
        $this->actingAs($admin)
            ->post(route('admin.tarifs.store'), [
                'zone_id' => null, 'poids_min' => 1, 'poids_max' => 3, 'prix' => 5000, 'actif' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tarifs', 2);
    }

    public function test_le_delai_express_ne_peut_pas_depasser_le_delai_standard(): void
    {
        $this->seed(TarificationSeeder::class);
        $admin = User::factory()->administrateur()->create();

        $valeurs = [
            'adresse_agence' => 'Agence de livraison, Analakely, Antananarivo',
            'coef_express' => 1.5, 'coef_urgente' => 1.25, 'supplement_par_kg' => 1500,
            'delai_standard_heures' => 48, 'delai_express_heures' => 72,
        ];

        
        $this->actingAs($admin)
            ->put(route('admin.parametres.update'), ['valeurs' => $valeurs])
            ->assertSessionHasErrors('valeurs.delai_express_heures');

        $valeurs['delai_express_heures'] = 12;

        $this->actingAs($admin)
            ->put(route('admin.parametres.update'), ['valeurs' => $valeurs])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('parametres', ['cle' => 'delai_standard_heures', 'valeur' => '48']);
    }
}