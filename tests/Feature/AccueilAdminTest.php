<?php

namespace Tests\Feature;

use App\Enums\StatutCompte;
use App\Models\Livreur;
use App\Models\Tarif;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccueilAdminTest extends TestCase
{
    use RefreshDatabase;

    private function accueil(User $user): array
    {
        return $this->actingAs($user)->get(route('dashboard'))->viewData('page')['props'];
    }

    public function test_l_accueil_de_l_administrateur_resume_l_administration(): void
    {
        $admin = User::factory()->administrateur()->create();

        Zone::create(['nom' => '1er arrondissement', 'description' => '', 'tarif_base' => 2000, 'statut' => StatutCompte::ACTIF]);
        Zone::create(['nom' => '2e arrondissement', 'description' => '', 'tarif_base' => 3000, 'statut' => StatutCompte::ACTIF]);
        Zone::create(['nom' => 'Zone fermée', 'description' => '', 'tarif_base' => 9000, 'statut' => StatutCompte::INACTIF]);

        Tarif::create(['zone_id' => null, 'poids_min' => 0, 'poids_max' => 1, 'prix' => 3000, 'actif' => true]);
        Tarif::create(['zone_id' => null, 'poids_min' => 1, 'poids_max' => 3, 'prix' => 5000, 'actif' => true]);
        Tarif::create(['zone_id' => null, 'poids_min' => 3, 'poids_max' => 5, 'prix' => 8000, 'actif' => false]);

        User::factory()->count(2)->agent()->create();
        User::factory()->agent()->create()->forceFill(['statut' => StatutCompte::INACTIF->value])->save();
        User::factory()->agent()->create()->forceFill(['supprime_le' => now()])->save();

        Livreur::factory()->count(2)->create();
        Livreur::factory()->inactif()->create();

        $cartes = collect($this->accueil($admin)['apercu'])->keyBy('cle');

        $this->assertSame(2, $cartes['zones']['nombre']);
        $this->assertSame(2, $cartes['tarifs']['nombre']);
        $this->assertSame(2, $cartes['agents']['nombre']);
        $this->assertSame(2, $cartes['livreurs']['nombre']);

        // Chaque carte mène à son écran
        $this->assertSame(route('admin.zones.index'), $cartes['zones']['url']);
        $this->assertSame(route('admin.utilisateurs.index'), $cartes['agents']['url']);
    }

    public function test_l_apercu_de_l_administration_est_reserve_a_l_administrateur(): void
    {
        foreach (['agent', 'client', 'livreur'] as $role) {
            $this->assertSame([], $this->accueil(User::factory()->{$role}()->create())['apercu']);
        }
    }
}