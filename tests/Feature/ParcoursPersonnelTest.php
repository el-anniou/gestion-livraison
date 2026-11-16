<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ParcoursPersonnelTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\AvecGrilleTarifaire;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->agent = User::factory()->agent()->create();
    }

    private function commandeAvecColis(CommandeStatut $statut, array $statutsColis): Commande
    {
        $commande = Commande::factory()->create(['statut' => $statut]);

        foreach ($statutsColis as $statutColis) {
            Colis::factory()->statut($statutColis)->create(['commande_id' => $commande->id]);
        }

        return $commande->load('colis');
    }

    private function donneesCommande(Client $client, array $surcharges = []): array
    {
        return array_merge([
            'client_id' => $client->id,
            'zone_id' => Zone::factory()->create()->id,
            'adresse_depart' => '12 rue Rabe, Isoraka, Antananarivo',
            'adresse_destination' => '5 rue Rakoto, Ivandry, Antananarivo',
            'type_livraison' => 'STANDARD',
            'priorite' => 'NORMALE',
            'colis' => [['description' => 'Documents', 'poids' => 0.8, 'valeur_declaree' => 10000, 'fragile' => false]],
        ], $surcharges);
    }

    // ---------- T7 : tout avancer en un clic ----------

    public function test_tout_avancer_fait_passer_tous_les_colis_a_l_etape_suivante_jusqu_a_l_agence(): void
    {
        $commande = $this->commandeAvecColis(CommandeStatut::CONFIRMEE, [ColisStatut::CREE, ColisStatut::CREE, ColisStatut::CREE]);

        foreach ([ColisStatut::PRIS_EN_CHARGE, ColisStatut::EN_TRANSIT, ColisStatut::ARRIVE_AGENCE] as $attendu) {
            $this->actingAs($this->agent)->post(route('commandes.avancer', $commande))->assertSessionHasNoErrors();

            foreach ($commande->colis as $colis) {
                $this->assertSame($attendu, $colis->fresh()->statut);
            }
        }

        // Chaque passage est tracé au nom de l'agent : 3 colis × 3 étapes
        $this->assertDatabaseCount('historique_statuts', 9);
        $this->assertDatabaseHas('historique_statuts', [
            'colis_id' => $commande->colis->first()->id,
            'ancien_statut' => 'CREE',
            'nouveau_statut' => 'PRIS_EN_CHARGE',
            'user_id' => $this->agent->id,
        ]);
        $this->assertSame(CommandeStatut::EN_PREPARATION, $commande->fresh()->statut);

        // Tous à l'agence : il n'y a plus rien à faire avancer
        $this->actingAs($this->agent)->post(route('commandes.avancer', $commande))->assertSessionHasErrors('commande');
    }

    public function test_tout_avancer_ne_fait_bouger_que_les_colis_les_moins_avances(): void
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION]);
        $enRetard = Colis::factory()->statut(ColisStatut::CREE)->create(['commande_id' => $commande->id]);
        $enAvance = Colis::factory()->statut(ColisStatut::PRIS_EN_CHARGE)->create(['commande_id' => $commande->id]);

        $this->actingAs($this->agent)->post(route('commandes.avancer', $commande))->assertSessionHasNoErrors();

        // La cible est « Pris en charge » : seul le colis en retard avance, les deux sont alors alignés
        $this->assertSame(ColisStatut::PRIS_EN_CHARGE, $enRetard->fresh()->statut);
        $this->assertSame(ColisStatut::PRIS_EN_CHARGE, $enAvance->fresh()->statut);
        $this->assertDatabaseCount('historique_statuts', 1);
    }

    public function test_tout_avancer_ignore_les_colis_annules_ou_deja_en_livraison(): void
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_LIVRAISON]);
        $aAvancer = Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create(['commande_id' => $commande->id]);
        $annule = Colis::factory()->statut(ColisStatut::ANNULE)->create(['commande_id' => $commande->id]);
        $enLivraison = Colis::factory()->statut(ColisStatut::EN_LIVRAISON)->create(['commande_id' => $commande->id]);

        // Le seul colis du circuit d'agence est déjà à l'agence : rien à faire
        $this->actingAs($this->agent)->post(route('commandes.avancer', $commande))->assertSessionHasErrors('commande');

        $this->assertSame(ColisStatut::ARRIVE_AGENCE, $aAvancer->fresh()->statut);
        $this->assertSame(ColisStatut::ANNULE, $annule->fresh()->statut);
        $this->assertSame(ColisStatut::EN_LIVRAISON, $enLivraison->fresh()->statut);
    }

    public function test_tout_avancer_est_impossible_sur_une_commande_non_confirmee_et_reserve_au_personnel(): void
    {
        $enAttente = $this->commandeAvecColis(CommandeStatut::EN_ATTENTE, [ColisStatut::CREE]);
        $this->actingAs($this->agent)->post(route('commandes.avancer', $enAttente))->assertSessionHasErrors('commande');
        $this->assertSame(ColisStatut::CREE, $enAttente->colis->first()->fresh()->statut);

        $confirmee = $this->commandeAvecColis(CommandeStatut::CONFIRMEE, [ColisStatut::CREE]);
        $this->actingAs($confirmee->client->user)->post(route('commandes.avancer', $confirmee))->assertForbidden();
        $this->assertSame(ColisStatut::CREE, $confirmee->colis->first()->fresh()->statut);
    }

    public function test_la_fiche_de_commande_propose_le_bouton_tout_avancer_au_personnel_seulement(): void
    {
        $commande = $this->commandeAvecColis(CommandeStatut::CONFIRMEE, [ColisStatut::CREE, ColisStatut::CREE]);

        $this->actingAs($this->agent)
            ->get(route('commandes.show', $commande))
            ->assertInertia(fn (Assert $page) => $page
                ->where('droits.avancer_tous', true)
                ->where('droits.cible_groupee', 'Pris en charge'));

        $this->actingAs($commande->client->user)
            ->get(route('commandes.show', $commande))
            ->assertInertia(fn (Assert $page) => $page->where('droits.avancer_tous', false));
    }

    // ---------- T1 : saisie en une étape ----------

    public function test_le_personnel_peut_creer_une_commande_deja_confirmee(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($this->agent)
            ->post(route('commandes.store'), $this->donneesCommande($client, ['confirmer' => true]))
            ->assertSessionHasNoErrors();

        $this->assertSame(CommandeStatut::CONFIRMEE, Commande::firstOrFail()->statut);
    }

    public function test_sans_la_case_la_commande_reste_en_attente_et_un_client_ne_peut_pas_se_confirmer(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($this->agent)
            ->post(route('commandes.store'), $this->donneesCommande($client, ['confirmer' => false]))
            ->assertSessionHasNoErrors();

        $this->actingAs($client->user)
            ->post(route('commandes.store'), $this->donneesCommande($client, ['confirmer' => true]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('commandes', 2);

        foreach (Commande::all() as $commande) {
            $this->assertSame(CommandeStatut::EN_ATTENTE, $commande->statut);
        }
    }

    // ---------- T2 : liste « À traiter » et confirmation rapide ----------

    public function test_le_filtre_a_traiter_ne_retient_que_les_commandes_en_attente_avec_leurs_actions(): void
    {
        $avecColis = $this->commandeAvecColis(CommandeStatut::EN_ATTENTE, [ColisStatut::CREE]);
        $sansColis = Commande::factory()->create(['statut' => CommandeStatut::EN_ATTENTE, 'montant' => 0]);
        $this->commandeAvecColis(CommandeStatut::CONFIRMEE, [ColisStatut::CREE]);

        $props = $this->actingAs($this->agent)
            ->get(route('commandes.index', ['a_traiter' => 1]))
            ->viewData('page')['props'];

        $lignes = collect($props['commandes']['data'])->keyBy('reference');

        $this->assertCount(2, $lignes);
        $this->assertSame(2, $props['compteurs']['a_traiter']);
        $this->assertTrue($lignes[$avecColis->reference]['peut_confirmer']);
        $this->assertFalse($lignes[$avecColis->reference]['a_completer']);
        $this->assertFalse($lignes[$sansColis->reference]['peut_confirmer']);
        $this->assertTrue($lignes[$sansColis->reference]['a_completer']);
    }

    public function test_la_confirmation_depuis_la_liste_passe_par_la_meme_regle(): void
    {
        $avecColis = $this->commandeAvecColis(CommandeStatut::EN_ATTENTE, [ColisStatut::CREE]);
        $sansColis = Commande::factory()->create(['statut' => CommandeStatut::EN_ATTENTE, 'montant' => 0]);

        $this->actingAs($this->agent)->post(route('commandes.confirmer', $avecColis))->assertSessionHasNoErrors();
        $this->assertSame(CommandeStatut::CONFIRMEE, $avecColis->fresh()->statut);

        // Une commande sans colis ne se confirme pas, même en forçant la requête
        $this->actingAs($this->agent)->post(route('commandes.confirmer', $sansColis))->assertSessionHasErrors('commande');
        $this->assertSame(CommandeStatut::EN_ATTENTE, $sansColis->fresh()->statut);
    }

    public function test_le_client_ne_voit_ni_onglet_ni_action_rapide(): void
    {
        $client = Client::factory()->create();
        $commande = Commande::factory()->create(['client_id' => $client->id, 'statut' => CommandeStatut::EN_ATTENTE]);
        Colis::factory()->create(['commande_id' => $commande->id]);

        $props = $this->actingAs($client->user)
            ->get(route('commandes.index', ['a_traiter' => 1]))
            ->viewData('page')['props'];

        $this->assertNull($props['compteurs']);
        $this->assertFalse($props['commandes']['data'][0]['peut_confirmer']);
        $this->assertFalse($props['commandes']['data'][0]['a_completer']);
    }
}