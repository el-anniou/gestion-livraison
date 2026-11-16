<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\TourneeStatut;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\HistoriqueStatut;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\Paiement;
use App\Models\Tarif;
use App\Models\Tournee;
use App\Models\User;
use App\Models\Zone;
use App\Services\HistoriqueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuppressionTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\AvecGrilleTarifaire;

    private User $agent;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->agent = User::factory()->agent()->create();
        $this->admin = User::factory()->administrateur()->create();
    }

    // ---------- Commande ----------

    public function test_une_commande_vide_en_attente_peut_etre_supprimee(): void
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_ATTENTE, 'montant' => 0]);

        $this->actingAs($this->agent)
            ->delete(route('commandes.destroy', $commande))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('commandes.index'));

        $this->assertModelMissing($commande);
    }

    public function test_une_commande_avec_colis_confirmee_ou_avec_paiement_ne_peut_pas_etre_supprimee(): void
    {
        $avecColis = Commande::factory()->has(Colis::factory(), 'colis')->create(['statut' => CommandeStatut::EN_ATTENTE]);
        $confirmee = Commande::factory()->create(['statut' => CommandeStatut::CONFIRMEE]);
        $avecPaiement = Commande::factory()->create(['statut' => CommandeStatut::EN_ATTENTE, 'montant' => 5000]);
        Paiement::factory()->annule()->create(['commande_id' => $avecPaiement->id, 'montant' => 5000]);

        foreach ([$avecColis, $confirmee, $avecPaiement] as $commande) {
            $this->actingAs($this->agent)
                ->delete(route('commandes.destroy', $commande))
                ->assertSessionHasErrors('suppression');

            $this->assertModelExists($commande);
        }
    }

    public function test_un_client_ne_peut_pas_supprimer_une_commande(): void
    {
        $client = Client::factory()->create();
        $commande = Commande::factory()->create(['client_id' => $client->id, 'statut' => CommandeStatut::EN_ATTENTE, 'montant' => 0]);

        $this->actingAs($client->user)->delete(route('commandes.destroy', $commande))->assertForbidden();

        $this->assertModelExists($commande);
    }

    // ---------- Colis ----------

    public function test_un_colis_cree_se_supprime_avec_sa_ligne_d_historique_et_le_montant_est_recalcule(): void
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::CONFIRMEE, 'montant' => 1]);
        $a = Colis::factory()->create(['commande_id' => $commande->id]);
        $b = Colis::factory()->create(['commande_id' => $commande->id]);

        foreach ([$a, $b] as $colis) {
            app(HistoriqueService::class)->enregistrer($colis, null, ColisStatut::CREE, $this->agent);
        }

        $this->actingAs($this->agent)
            ->delete(route('colis.destroy', $a))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('commandes.show', $commande));

        $this->assertModelMissing($a);
        $this->assertDatabaseMissing('historique_statuts', ['colis_id' => $a->id]);
        $this->assertModelExists($b);
        $this->assertDatabaseHas('historique_statuts', ['colis_id' => $b->id]);
        $this->assertNotSame(1, $commande->fresh()->montant);
    }

    public function test_le_dernier_colis_d_une_commande_en_attente_peut_etre_supprime(): void
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_ATTENTE, 'montant' => 5000]);
        $colis = Colis::factory()->create(['commande_id' => $commande->id]);

        $this->actingAs($this->agent)->delete(route('colis.destroy', $colis))->assertSessionHasNoErrors();

        $this->assertModelMissing($colis);
        $this->assertSame(0, $commande->fresh()->montant);
        $this->assertSame(CommandeStatut::EN_ATTENTE, $commande->fresh()->statut);
    }

    public function test_un_colis_deja_traite_ou_dernier_d_une_commande_confirmee_ne_peut_pas_etre_supprime(): void
    {
        // Colis pris en charge (commande en préparation)
        $enPreparation = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION]);
        $pris = Colis::factory()->statut(ColisStatut::PRIS_EN_CHARGE)->create(['commande_id' => $enPreparation->id]);

        // Dernier colis d'une commande confirmée
        $confirmee = Commande::factory()->create(['statut' => CommandeStatut::CONFIRMEE]);
        $dernier = Colis::factory()->create(['commande_id' => $confirmee->id]);

        // Colis « Créé » qui a déjà plusieurs lignes d'historique
        $autre = Commande::factory()->create(['statut' => CommandeStatut::CONFIRMEE]);
        Colis::factory()->create(['commande_id' => $autre->id]);
        $avecHistorique = Colis::factory()->create(['commande_id' => $autre->id]);
        foreach ([null, ColisStatut::CREE] as $ancien) {
            HistoriqueStatut::create([
                'colis_id' => $avecHistorique->id, 'user_id' => $this->agent->id,
                'ancien_statut' => $ancien, 'nouveau_statut' => ColisStatut::CREE,
            ]);
        }

        foreach ([$pris, $dernier, $avecHistorique] as $colis) {
            $this->actingAs($this->agent)->delete(route('colis.destroy', $colis))->assertSessionHasErrors('suppression');

            $this->assertModelExists($colis);
        }
    }

    public function test_un_client_ne_peut_pas_supprimer_un_colis(): void
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_ATTENTE]);
        $colis = Colis::factory()->create(['commande_id' => $commande->id]);

        $this->actingAs($commande->client->user)->delete(route('colis.destroy', $colis))->assertForbidden();

        $this->assertModelExists($colis);
    }

    // ---------- Tournée ----------

    public function test_une_tournee_planifiee_ou_annulee_se_supprime_sans_toucher_aux_colis(): void
    {
        foreach ([TourneeStatut::PLANIFIEE, TourneeStatut::ANNULEE] as $statut) {
            $tournee = Tournee::factory()->create(['statut' => $statut]);
            $colis = Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create();
            $tournee->colis()->attach($colis->id, ['ordre' => 1]);

            $this->actingAs($this->agent)
                ->delete(route('gestion.tournees.destroy', $tournee))
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('gestion.tournees.index'));

            $this->assertModelMissing($tournee);
            $this->assertDatabaseMissing('tournee_details', ['tournee_id' => $tournee->id]);
            $this->assertSame(ColisStatut::ARRIVE_AGENCE, $colis->fresh()->statut);
        }
    }

    public function test_une_tournee_en_cours_terminee_ou_avec_livraison_ne_peut_pas_etre_supprimee(): void
    {
        $enCours = Tournee::factory()->create(['statut' => TourneeStatut::EN_COURS]);
        $terminee = Tournee::factory()->create(['statut' => TourneeStatut::TERMINEE]);
        $avecLivraison = Tournee::factory()->create(['statut' => TourneeStatut::PLANIFIEE]);
        Livraison::factory()->create(['tournee_id' => $avecLivraison->id]);

        foreach ([$enCours, $terminee, $avecLivraison] as $tournee) {
            $this->actingAs($this->agent)
                ->delete(route('gestion.tournees.destroy', $tournee))
                ->assertSessionHasErrors('suppression');

            $this->assertModelExists($tournee);
        }
    }

    // ---------- Tarif, zone ----------

    public function test_l_administrateur_supprime_un_tarif_et_l_agent_ne_le_peut_pas(): void
    {
        $tarif = Tarif::factory()->create();

        $this->actingAs($this->agent)->delete(route('admin.tarifs.destroy', $tarif))->assertForbidden();
        $this->assertModelExists($tarif);

        $this->actingAs($this->admin)->delete(route('admin.tarifs.destroy', $tarif))->assertSessionHasNoErrors();
        $this->assertModelMissing($tarif);
    }

    public function test_une_zone_sans_commande_se_supprime_avec_ses_tarifs_propres(): void
    {
        $zone = Zone::factory()->create();
        $propre = Tarif::factory()->pourZone($zone)->create();
        $general = Tarif::factory()->create();

        $this->actingAs($this->agent)->delete(route('admin.zones.destroy', $zone))->assertForbidden();

        $this->actingAs($this->admin)->delete(route('admin.zones.destroy', $zone))->assertSessionHasNoErrors();

        $this->assertModelMissing($zone);
        $this->assertModelMissing($propre);
        $this->assertModelExists($general);   // le tarif général n'est pas touché
    }

    public function test_une_zone_avec_des_commandes_ne_peut_pas_etre_supprimee(): void
    {
        $commande = Commande::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.zones.destroy', $commande->zone))
            ->assertSessionHasErrors('suppression');

        $this->assertModelExists($commande->zone);
    }

    // ---------- Client, livreur ----------

    // ---------- Accès ----------

    public function test_les_clients_et_les_livreurs_ne_suppriment_ni_clients_ni_livreurs_ni_tournees(): void
    {
        $client = Client::factory()->create();
        $livreur = Livreur::factory()->create();
        $tournee = Tournee::factory()->create();

        foreach ([$client->user, $livreur->user] as $acteur) {
            $this->actingAs($acteur)->delete(route('gestion.clients.destroy', $client))->assertForbidden();
            $this->actingAs($acteur)->delete(route('gestion.livreurs.destroy', $livreur))->assertForbidden();
            $this->actingAs($acteur)->delete(route('gestion.tournees.destroy', $tournee))->assertForbidden();
        }

        $this->assertModelExists($client);
        $this->assertModelExists($livreur);
        $this->assertModelExists($tournee);
    }
}