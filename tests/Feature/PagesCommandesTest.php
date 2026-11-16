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
use App\Models\Paiement;
use App\Enums\PaiementStatut;

class PagesCommandesTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\AvecGrilleTarifaire;

    public function test_un_client_ne_voit_que_ses_commandes_meme_en_forcant_la_recherche(): void
    {
        $moi = Client::factory()->create();
        $autre = Client::factory()->create();

        $maCommande = Commande::factory()->create(['client_id' => $moi->id]);
        Commande::factory()->count(2)->create(['client_id' => $autre->id]);

        $this->actingAs($moi->user)
            ->get(route('commandes.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Commandes/Index')
                ->has('commandes.data', 1)
                ->where('commandes.data.0.reference', $maCommande->reference));

        // Une recherche large ne contourne pas le filtre de propriétaire
        $this->actingAs($moi->user)
            ->get(route('commandes.index', ['q' => 'CMD']))
            ->assertInertia(fn (Assert $page) => $page->has('commandes.data', 1));
    }

    public function test_le_personnel_filtre_les_commandes_par_statut_et_par_montant(): void
    {
        $agent = User::factory()->agent()->create();

        Commande::factory()->create(['statut' => CommandeStatut::CONFIRMEE, 'montant' => 10000]);
        Commande::factory()->create(['statut' => CommandeStatut::CONFIRMEE, 'montant' => 60000]);
        Commande::factory()->create(['statut' => CommandeStatut::LIVREE, 'montant' => 60000]);

        $this->actingAs($agent)
            ->get(route('commandes.index', ['statut' => 'CONFIRMEE']))
            ->assertInertia(fn (Assert $page) => $page->has('commandes.data', 2));

        $this->actingAs($agent)
            ->get(route('commandes.index', ['statut' => 'CONFIRMEE', 'montant_min' => 50000]))
            ->assertInertia(fn (Assert $page) => $page->has('commandes.data', 1));

        $this->actingAs($agent)
            ->get(route('commandes.index', ['montant_max' => 20000]))
            ->assertInertia(fn (Assert $page) => $page->has('commandes.data', 1));
    }

    public function test_le_personnel_cherche_une_commande_par_telephone_du_client(): void
    {
        $agent = User::factory()->agent()->create();

        $userCherche = User::factory()->client()->create(['telephone' => '034 99 999 99']);
        $clientCherche = Client::factory()->create(['user_id' => $userCherche->id]);
        Commande::factory()->create(['client_id' => $clientCherche->id]);
        Commande::factory()->count(2)->create();

        $this->actingAs($agent)
            ->get(route('commandes.index', ['q' => '99 999']))
            ->assertInertia(fn (Assert $page) => $page->has('commandes.data', 1));
    }

    public function test_la_liste_des_colis_se_filtre_par_reference_et_par_statut(): void
    {
        $agent = User::factory()->agent()->create();

        $a = Colis::factory()->create();
        Colis::factory()->statut(ColisStatut::EN_TRANSIT)->create();

        $this->actingAs($agent)
            ->get(route('colis.index', ['reference' => $a->reference]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Colis/Index')
                ->has('colis.data', 1)
                ->where('colis.data.0.reference', $a->reference));

        $this->actingAs($agent)
            ->get(route('colis.index', ['statut' => 'EN_TRANSIT']))
            ->assertInertia(fn (Assert $page) => $page->has('colis.data', 1));
    }

    public function test_un_client_n_a_pas_acces_a_la_liste_des_colis(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($client->user)->get(route('colis.index'))->assertForbidden();
    }

    public function test_la_fiche_d_un_colis_affiche_son_historique(): void
    {
        $agent = User::factory()->agent()->create();
        $client = Client::factory()->create();
        $zone = Zone::factory()->create();

        // Les colis sont enregistrés par l'agent, pas par le client
        $this->actingAs($agent)->post(route('commandes.store'), [
            'client_id' => $client->id,
            'zone_id' => $zone->id,
            'adresse_depart' => 'A',
            'adresse_destination' => 'B',
            'type_livraison' => 'STANDARD',
            'priorite' => 'NORMALE',
            'colis' => [['description' => 'Documents', 'poids' => 1, 'valeur_declaree' => 0, 'fragile' => false]],
        ])->assertSessionHasNoErrors();

        $colis = Colis::firstOrFail();

        $this->actingAs($client->user)
            ->get(route('colis.show', $colis))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Colis/Show')
                ->has('historique', 1)
                ->where('historique.0.ancien', null)
                ->where('historique.0.nouveau', 'Créé')
                ->where('historique.0.auteur', $agent->prenom . ' ' . $agent->nom));
    }

        public function test_la_liste_des_commandes_indique_le_reglement(): void
    {
        $agent = User::factory()->agent()->create();

        $payee = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION, 'montant' => 15000]);
        Paiement::factory()->create(['commande_id' => $payee->id, 'montant' => 15000]);

        $aValider = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION, 'montant' => 8000]);
        Paiement::factory()->create(['commande_id' => $aValider->id, 'montant' => 8000, 'statut' => PaiementStatut::EN_ATTENTE]);

        $nonPayee = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION, 'montant' => 5000]);

        // Le paiement annulé ne compte pas : la commande reste « non payée »
        $annulee = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION, 'montant' => 6000]);
        Paiement::factory()->annule()->create(['commande_id' => $annulee->id, 'montant' => 6000]);

        $props = $this->actingAs($agent)->get(route('commandes.index'))->viewData('page')['props'];
        $lignes = collect($props['commandes']['data'])->keyBy('reference');

        $this->assertSame('PAYEE', $lignes[$payee->reference]['reglement']['valeur']);
        $this->assertSame('EN_ATTENTE', $lignes[$aValider->reference]['reglement']['valeur']);
        $this->assertSame('NON_PAYEE', $lignes[$nonPayee->reference]['reglement']['valeur']);
        $this->assertSame('NON_PAYEE', $lignes[$annulee->reference]['reglement']['valeur']);
    }
}