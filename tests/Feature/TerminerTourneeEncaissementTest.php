<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\PaiementStatut;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Paiement;
use App\Models\Tournee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TerminerTourneeEncaissementTest extends TestCase
{
    use RefreshDatabase;

    private Livreur $livreur;

    private Tournee $tournee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->livreur = Livreur::factory()->create();
        $this->tournee = Tournee::factory()->create([
            'livreur_id' => $this->livreur->id,
            'statut' => TourneeStatut::EN_COURS,
            'date_tournee' => today()->toDateString(),
        ]);
    }

    /** Une commande de $nombre colis en cours de livraison, dans la tournée. */
    private function commande(int $nombre = 1, int $montant = 9000): Commande
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_LIVRAISON, 'montant' => $montant]);

        foreach (range(1, $nombre) as $ordre) {
            $colis = Colis::factory()->statut(ColisStatut::EN_LIVRAISON)->create(['commande_id' => $commande->id]);
            $this->tournee->colis()->attach($colis->id, ['ordre' => $ordre]);
        }

        return $commande->load('colis');
    }

    private function livrer(Colis $colis)
    {
        return $this->actingAs($this->livreur->user)
            ->post(route('livreur.tournees.colis.livrer', [$this->tournee, $colis]), ['nom_receptionnaire' => 'Rabe']);
    }

    private function echec(Colis $colis)
    {
        return $this->actingAs($this->livreur->user)
            ->post(route('livreur.tournees.colis.echec', [$this->tournee, $colis]), ['motif_echec' => 'CLIENT_ABSENT']);
    }

    private function terminer()
    {
        return $this->actingAs($this->livreur->user)->post(route('livreur.tournees.terminer', $this->tournee));
    }

    private function droits(): array
    {
        return $this->actingAs($this->livreur->user)
            ->get(route('livreur.tournees.show', $this->tournee))->viewData('page')['props']['droits'];
    }

    // ---------- E1 et E3 : encaisser avant de terminer ----------

    public function test_une_commande_livree_et_non_encaissee_empeche_de_terminer_la_tournee(): void
    {
        $commande = $this->commande();

        $this->livrer($commande->colis->first())->assertSessionHasNoErrors();
        $this->assertSame(CommandeStatut::LIVREE, $commande->fresh()->statut);

        $this->terminer()->assertSessionHasErrors('tournee');
        $this->assertStringContainsString($commande->reference, session('errors')->getBag('default')->first('tournee'));
        $this->assertSame(TourneeStatut::EN_COURS, $this->tournee->fresh()->statut);

        // L'écran : le bouton « Terminer » est masqué, la commande à encaisser est citée
        $droits = $this->droits();
        $this->assertFalse($droits['terminer']);
        $this->assertSame([$commande->reference], $droits['a_encaisser_refs']);
    }

    public function test_apres_l_encaissement_la_tournee_peut_se_terminer(): void
    {
        $commande = $this->commande();
        $this->livrer($commande->colis->first());

        $this->actingAs($this->livreur->user)
            ->post(route('livreur.commandes.paiement.store', $commande), ['montant' => 9000, 'mode_paiement' => 'PAIEMENT_LIVRAISON'])
            ->assertSessionHasNoErrors();

        $droits = $this->droits();
        $this->assertTrue($droits['terminer']);
        $this->assertSame([], $droits['a_encaisser_refs']);

        $this->terminer()->assertSessionHasNoErrors();
        $this->assertSame(TourneeStatut::TERMINEE, $this->tournee->fresh()->statut);
    }

    public function test_toutes_les_commandes_livrees_doivent_etre_encaissees(): void
    {
        $a = $this->commande(1, 9000);
        $b = $this->commande(2, 12000);

        foreach ([$a, $b] as $commande) {
            foreach ($commande->colis as $colis) {
                $this->livrer($colis);
            }
        }

        $this->terminer()->assertSessionHasErrors('tournee');
        $this->assertEqualsCanonicalizing([$a->reference, $b->reference], $this->droits()['a_encaisser_refs']);

        // Une seule encaissée : l'autre bloque encore
        $this->actingAs($this->livreur->user)
            ->post(route('livreur.commandes.paiement.store', $a), ['montant' => 9000, 'mode_paiement' => 'PAIEMENT_LIVRAISON'])
            ->assertSessionHasNoErrors();

        $this->terminer()->assertSessionHasErrors('tournee');
        $this->assertSame([$b->reference], $this->droits()['a_encaisser_refs']);

        $this->actingAs($this->livreur->user)
            ->post(route('livreur.commandes.paiement.store', $b), ['montant' => 12000, 'mode_paiement' => 'PAIEMENT_LIVRAISON'])
            ->assertSessionHasNoErrors();

        $this->terminer()->assertSessionHasNoErrors();
        $this->assertSame(TourneeStatut::TERMINEE, $this->tournee->fresh()->statut);
    }

    // ---------- E2 : ce qui ne bloque pas ----------

    public function test_une_commande_deja_payee_a_l_agence_ne_bloque_pas(): void
    {
        $commande = $this->commande();
        Paiement::factory()->create(['commande_id' => $commande->id, 'montant' => 9000]);

        $this->livrer($commande->colis->first());

        $this->terminer()->assertSessionHasNoErrors();
        $this->assertSame(TourneeStatut::TERMINEE, $this->tournee->fresh()->statut);
    }

    public function test_un_paiement_annonce_en_attente_de_validation_ne_bloque_pas(): void
    {
        $commande = $this->commande();
        Paiement::factory()->create(['commande_id' => $commande->id, 'montant' => 9000, 'statut' => PaiementStatut::EN_ATTENTE]);

        $this->livrer($commande->colis->first());

        $this->terminer()->assertSessionHasNoErrors();
    }

    public function test_un_paiement_annule_ne_dispense_pas_d_encaisser(): void
    {
        $commande = $this->commande();
        Paiement::factory()->annule()->create(['commande_id' => $commande->id, 'montant' => 9000]);

        $this->livrer($commande->colis->first());

        $this->terminer()->assertSessionHasErrors('tournee');
    }

    public function test_une_commande_partiellement_livree_ne_bloque_pas(): void
    {
        $commande = $this->commande(2);
        [$premier, $second] = $commande->colis->all();

        $this->livrer($premier);
        $this->echec($second);

        // Un colis en échec : la commande n'est pas « livrée », le paiement attend la fin des livraisons
        $this->assertSame(CommandeStatut::EN_PREPARATION, $commande->fresh()->statut);

        $this->terminer()->assertSessionHasNoErrors();
        $this->assertSame(TourneeStatut::TERMINEE, $this->tournee->fresh()->statut);
    }

    public function test_une_tournee_dont_tous_les_colis_sont_en_echec_se_termine(): void
    {
        $commande = $this->commande();

        $this->echec($commande->colis->first());

        $this->terminer()->assertSessionHasNoErrors();
    }

    // ---------- Les règles précédentes tiennent toujours ----------

    public function test_il_faut_toujours_avoir_traite_tous_les_colis(): void
    {
        $this->commande(2);

        $this->terminer()->assertSessionHasErrors('tournee');
        $this->assertSame(TourneeStatut::EN_COURS, $this->tournee->fresh()->statut);
        $this->assertFalse($this->droits()['terminer']);
    }
}