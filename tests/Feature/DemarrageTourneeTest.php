<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Tournee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemarrageTourneeTest extends TestCase
{
    use RefreshDatabase;

    private Livreur $livreur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->livreur = Livreur::factory()->create();
    }

    /** Tournée planifiée dans quelques jours : le démarrage ne dépend pas de la date. */
    private function tournee(array $surcharges = []): Tournee
    {
        return Tournee::factory()->create(array_merge([
            'livreur_id' => $this->livreur->id,
            'date_tournee' => now()->addDays(3)->toDateString(),
            'heure_depart' => '08:00:00',
            'heure_fin' => '12:00:00',
            'statut' => TourneeStatut::PLANIFIEE,
        ], $surcharges));
    }

    /** Une commande de $nombre colis, dans la tournée. */
    private function commandeDans(Tournee $tournee, int $nombre = 2, ColisStatut $statut = ColisStatut::ARRIVE_AGENCE): Commande
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION]);
        $colis = Colis::factory()->count($nombre)->statut($statut)->create(['commande_id' => $commande->id]);
        $tournee->colis()->attach($colis->pluck('id')->all());

        return $commande->load('colis');
    }

    private function demarrer(Tournee $tournee)
    {
        return $this->actingAs($this->livreur->user)->post(route('livreur.tournees.demarrer', $tournee));
    }

    public function test_le_livreur_demarre_sa_tournee_sans_condition_de_date_et_tous_les_colis_passent_en_livraison(): void
    {
        $tournee = $this->tournee();
        $commande = $this->commandeDans($tournee, 2);
        $autre = $this->commandeDans($tournee, 1);

        $this->demarrer($tournee)->assertSessionHasNoErrors();

        $this->assertSame(TourneeStatut::EN_COURS, $tournee->fresh()->statut);

        foreach ($commande->colis->merge($autre->colis) as $colis) {
            $this->assertSame(ColisStatut::EN_LIVRAISON, $colis->fresh()->statut);

            // Chaque passage est tracé au nom du livreur
            $this->assertDatabaseHas('historique_statuts', [
                'colis_id' => $colis->id,
                'nouveau_statut' => 'EN_LIVRAISON',
                'user_id' => $this->livreur->user->id,
            ]);
        }

        $this->assertSame(CommandeStatut::EN_LIVRAISON, $commande->fresh()->statut);
    }

    public function test_un_colis_en_echec_reaffecte_repart_au_demarrage(): void
    {
        $tournee = $this->tournee();
        $commande = $this->commandeDans($tournee, 1, ColisStatut::ECHEC_LIVRAISON);

        $this->demarrer($tournee)->assertSessionHasNoErrors();

        $this->assertSame(ColisStatut::EN_LIVRAISON, $commande->colis->first()->fresh()->statut);
        $this->assertSame(CommandeStatut::EN_LIVRAISON, $commande->fresh()->statut);
    }

    public function test_une_tournee_vide_ne_peut_pas_demarrer(): void
    {
        $tournee = $this->tournee();

        $this->demarrer($tournee)->assertSessionHasErrors('tournee');

        $this->assertSame(TourneeStatut::PLANIFIEE, $tournee->fresh()->statut);
    }

    public function test_un_colis_pas_encore_a_l_agence_empeche_le_depart(): void
    {
        $tournee = $this->tournee();
        $commande = $this->commandeDans($tournee, 1, ColisStatut::EN_TRANSIT);

        $this->demarrer($tournee)->assertSessionHasErrors('tournee');

        $this->assertSame(TourneeStatut::PLANIFIEE, $tournee->fresh()->statut);
        $this->assertSame(ColisStatut::EN_TRANSIT, $commande->colis->first()->fresh()->statut);
    }

    public function test_une_seule_tournee_en_cours_a_la_fois(): void
    {
        $this->tournee(['statut' => TourneeStatut::EN_COURS, 'date_tournee' => now()->toDateString()]);
        $seconde = $this->tournee(['date_tournee' => now()->addDays(5)->toDateString()]);
        $commande = $this->commandeDans($seconde, 1);

        $this->demarrer($seconde)->assertSessionHasErrors('tournee');

        $this->assertSame(TourneeStatut::PLANIFIEE, $seconde->fresh()->statut);
        $this->assertSame(ColisStatut::ARRIVE_AGENCE, $commande->colis->first()->fresh()->statut);
    }

    public function test_un_autre_livreur_ne_peut_pas_demarrer_cette_tournee(): void
    {
        $tournee = $this->tournee();
        $this->commandeDans($tournee, 1);

        $reponse = $this->actingAs(Livreur::factory()->create()->user)->post(route('livreur.tournees.demarrer', $tournee));

        $this->assertContains($reponse->getStatusCode(), [403, 404]);
        $this->assertSame(TourneeStatut::PLANIFIEE, $tournee->fresh()->statut);
    }
}