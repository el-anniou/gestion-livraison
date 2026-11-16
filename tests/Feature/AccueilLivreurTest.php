<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\IssueLivraison;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\Tournee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccueilLivreurTest extends TestCase
{
    use RefreshDatabase;

    private function resume(Livreur $livreur): array
    {
        return $this->actingAs($livreur->user)->get(route('dashboard'))->viewData('page')['props']['livreur'];
    }

    public function test_le_livreur_voit_sa_tournee_en_cours_sa_progression_et_la_prochaine(): void
    {
        $livreur = Livreur::factory()->create();

        $enCours = Tournee::factory()->create([
            'livreur_id' => $livreur->id, 'statut' => TourneeStatut::EN_COURS, 'date_tournee' => today()->toDateString(),
        ]);
        $livre = Colis::factory()->statut(ColisStatut::LIVRE)->create();
        $a = Colis::factory()->statut(ColisStatut::EN_LIVRAISON)->create();
        $b = Colis::factory()->statut(ColisStatut::EN_LIVRAISON)->create();
        $enCours->colis()->attach([$livre->id => ['ordre' => 1], $a->id => ['ordre' => 2], $b->id => ['ordre' => 3]]);

        Livraison::factory()->create([
            'tournee_id' => $enCours->id, 'colis_id' => $livre->id, 'issue' => IssueLivraison::SUCCES, 'date_heure' => now(),
        ]);

        $prochaine = Tournee::factory()->create([
            'livreur_id' => $livreur->id, 'statut' => TourneeStatut::PLANIFIEE,
            'date_tournee' => today()->addDays(2)->toDateString(), 'heure_depart' => '09:00:00', 'heure_fin' => '13:00:00',
        ]);
        $prochaine->colis()->attach(Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create()->id, ['ordre' => 1]);

        // Une livraison réussie d'un autre livreur, ou d'un autre jour, ne compte pas
        Livraison::factory()->create(['issue' => IssueLivraison::SUCCES, 'date_heure' => now()]);
        Livraison::factory()->create([
            'tournee_id' => $enCours->id, 'colis_id' => Colis::factory()->statut(ColisStatut::LIVRE)->create()->id,
            'issue' => IssueLivraison::SUCCES, 'date_heure' => now()->subDays(3),
        ]);

        $resume = $this->resume($livreur);

        $this->assertSame($enCours->reference, $resume['en_cours']);
        $this->assertSame($enCours->id, $resume['en_cours_id']);
        $this->assertSame(3, $resume['total']);
        $this->assertSame(2, $resume['restants']);
        $this->assertSame(2, $resume['a_effectuer']);
        $this->assertSame(1, $resume['livres_aujourdhui']);

        $this->assertSame($prochaine->id, $resume['prochaine']['id']);
        $this->assertSame($prochaine->reference, $resume['prochaine']['reference']);
        $this->assertSame(today()->addDays(2)->format('d/m/Y'), $resume['prochaine']['date']);
        $this->assertSame('09:00 – 13:00', $resume['prochaine']['creneau']);
        $this->assertSame(1, $resume['prochaine']['colis_count']);
    }

    public function test_sans_tournee_l_accueil_du_livreur_est_vide(): void
    {
        $resume = $this->resume(Livreur::factory()->create());

        $this->assertNull($resume['en_cours']);
        $this->assertNull($resume['en_cours_id']);
        $this->assertNull($resume['prochaine']);
        $this->assertSame(0, $resume['total']);
        $this->assertSame(0, $resume['a_effectuer']);
        $this->assertSame(0, $resume['livres_aujourdhui']);
    }

    public function test_les_tournees_terminees_n_apparaissent_pas_sur_l_accueil(): void
    {
        $livreur = Livreur::factory()->create();
        Tournee::factory()->create(['livreur_id' => $livreur->id, 'statut' => TourneeStatut::TERMINEE, 'date_tournee' => today()->subDay()->toDateString()]);

        $resume = $this->resume($livreur);

        $this->assertSame(0, $resume['a_effectuer']);
        $this->assertNull($resume['prochaine']);
    }
}