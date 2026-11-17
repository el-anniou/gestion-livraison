<?php

namespace Tests\Feature;

use App\Enums\StatutCompte;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\AvecGrilleTarifaire;
use Tests\TestCase;

class PageAccueilTest extends TestCase
{
    use RefreshDatabase;
    use AvecGrilleTarifaire;

    public function test_la_page_d_accueil_est_publique(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Accueil')->has('apercu'));
    }

    public function test_la_page_d_accueil_donne_des_chiffres_reels(): void
    {
        Zone::create(['nom' => '1er arrondissement', 'description' => '', 'tarif_base' => 2000, 'statut' => StatutCompte::ACTIF]);
        Zone::create(['nom' => '2e arrondissement', 'description' => '', 'tarif_base' => 3000, 'statut' => StatutCompte::ACTIF]);
        Zone::create(['nom' => 'Zone fermée', 'description' => '', 'tarif_base' => 9000, 'statut' => StatutCompte::INACTIF]);

        $apercu = $this->get('/')->viewData('page')['props']['apercu'];

        $this->assertSame(2, $apercu['zones']);
        // Petit colis de 0,5 kg dans la zone la moins chère : 2 000 (base) + 3 000 (tranche de 0 à 1 kg)
        $this->assertSame(5000, $apercu['a_partir_de']);
        $this->assertIsInt($apercu['delai_express_heures']);
        $this->assertIsInt($apercu['delai_standard_heures']);
    }

    public function test_la_page_d_accueil_tient_sans_zone(): void
    {
        $apercu = $this->get('/')->viewData('page')['props']['apercu'];

        $this->assertSame(0, $apercu['zones']);
        $this->assertNull($apercu['a_partir_de']);
    }

    public function test_un_utilisateur_connecte_est_envoye_a_son_tableau_de_bord(): void
    {
        foreach (['administrateur', 'agent', 'client', 'livreur'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())->get('/')->assertRedirect(route('dashboard'));
        }
    }

    public function test_les_pages_de_connexion_et_d_inscription_sont_accessibles_aux_visiteurs(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get(route('inscription'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/Inscription'));
    }
}