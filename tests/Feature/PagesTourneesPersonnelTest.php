<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Tournee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PagesTourneesPersonnelTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_pages_de_gestion_d_une_tournee_planifiee_s_affichent(): void
    {
        $agent = User::factory()->agent()->create();
        $tournee = Tournee::factory()->create([
            'statut' => TourneeStatut::PLANIFIEE,
            'date_tournee' => now()->addDay()->toDateString(),
        ]);

        // Une commande dont le colis est à l'agence : l'onglet « à affecter » la compte
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION]);
        Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create(['commande_id' => $commande->id]);

        $this->actingAs($agent)
            ->get(route('gestion.tournees.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Tournees/Index')->where('a_affecter_total', 1));

        $this->actingAs($agent)->get(route('gestion.tournees.create'))->assertOk();
        $this->actingAs($agent)->get(route('gestion.tournees.edit', $tournee))->assertOk();

        // La fiche ne propose plus de liste d'ajout : elle renvoie vers l'onglet d'affectation
        $this->actingAs($agent)
            ->get(route('gestion.tournees.show', $tournee))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tournees/Show')
                ->has('commandes', 0)
                ->missing('affectables')
                ->where('droits.ajouter', true)
                ->where('droits.gerer', true));
    }

    public function test_la_fiche_regroupe_les_colis_par_commande(): void
    {
        $agent = User::factory()->agent()->create();
        $tournee = Tournee::factory()->create([
            'statut' => TourneeStatut::PLANIFIEE,
            'date_tournee' => now()->addDay()->toDateString(),
        ]);

        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION]);
        $colis = Colis::factory()->count(2)->statut(ColisStatut::ARRIVE_AGENCE)->create(['commande_id' => $commande->id]);
        $tournee->colis()->attach($colis->pluck('id')->all());

        $this->actingAs($agent)
            ->get(route('gestion.tournees.show', $tournee))
            ->assertInertia(fn (Assert $page) => $page
                ->has('commandes', 1)
                ->has('commandes.0.colis', 2)
                ->where('tournee.nombre_colis', 2));
    }

    public function test_la_fiche_d_une_tournee_en_cours_n_offre_aucune_gestion_au_personnel(): void
    {
        $agent = User::factory()->agent()->create();
        $tournee = Tournee::factory()->create(['statut' => TourneeStatut::EN_COURS]);

        $this->actingAs($agent)
            ->get(route('gestion.tournees.show', $tournee))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('droits.ajouter', false)
                ->where('droits.gerer', false)
                ->where('droits.annuler', false));
    }
}