<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Parametre;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommandesTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\AvecGrilleTarifaire;

    /** Données valides d'une commande de deux colis (saisie par le personnel). */
    private function donnees(array $surcharges = []): array
    {
        return array_merge([
            'zone_id' => Zone::factory()->create()->id,
            'adresse_depart' => '12 rue Rabe, Isoraka, Antananarivo',
            'adresse_destination' => '5 rue Rakoto, Ivandry, Antananarivo',
            'type_livraison' => 'STANDARD',
            'priorite' => 'NORMALE',
            'colis' => [
                ['description' => 'Documents', 'poids' => 0.8, 'valeur_declaree' => 10000, 'fragile' => false],
                ['description' => 'Chaussures', 'poids' => 2.5, 'valeur_declaree' => 50000, 'fragile' => true],
            ],
        ], $surcharges);
    }

    private function commandeAvecColis(CommandeStatut $statut = CommandeStatut::CONFIRMEE, int $colis = 2, array $attributs = []): Commande
    {
        return Commande::factory()
            ->has(Colis::factory()->count($colis), 'colis')
            ->create(array_merge(['statut' => $statut], $attributs));
    }

    // ---------- Création ----------

    public function test_un_client_cree_sa_commande_sans_colis(): void
    {
        $client = Client::factory()->create();

        // Avec ou sans champ « colis » : ceux envoyés par un client sont ignorés
        $sansColis = $this->donnees();
        unset($sansColis['colis']);

        foreach ([$sansColis, $this->donnees()] as $donnees) {
            $this->actingAs($client->user)
                ->post(route('commandes.store'), $donnees)
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('commandes', 2);

        foreach (Commande::all() as $commande) {
            $this->assertSame($client->id, $commande->client_id);
            $this->assertSame($client->user->id, $commande->cree_par);
            $this->assertSame(CommandeStatut::EN_ATTENTE, $commande->statut);
            $this->assertSame(0, $commande->montant);
            $this->assertCount(0, $commande->colis);
        }

        $this->assertDatabaseCount('colis', 0);
        $this->assertDatabaseCount('historique_statuts', 0);
    }

    /** Cas de test n° 2 et 3 du cahier des charges : commande valide, plusieurs colis. */
    public function test_un_agent_cree_une_commande_avec_plusieurs_colis_pour_un_client(): void
    {
        $agent = User::factory()->agent()->create();
        $client = Client::factory()->create();

        $this->actingAs($agent)
            ->post(route('commandes.store'), $this->donnees(['client_id' => $client->id]))
            ->assertSessionHasNoErrors();

        $commande = Commande::firstOrFail();

        $this->assertMatchesRegularExpression('/^CMD-\d{4}-\d{5}$/', $commande->reference);
        $this->assertSame($client->id, $commande->client_id);
        $this->assertSame($agent->id, $commande->cree_par);
        $this->assertSame(CommandeStatut::EN_ATTENTE, $commande->statut);
        $this->assertGreaterThan(0, $commande->montant);

        $this->assertCount(2, $commande->colis);
        foreach ($commande->colis as $colis) {
            $this->assertSame(ColisStatut::CREE, $colis->statut);
            $this->assertMatchesRegularExpression('/^COL-\d{4}-\d{5}$/', $colis->reference);
        }

        // RM06 : chaque colis a une première ligne d'historique, au nom de l'agent
        $this->assertDatabaseCount('historique_statuts', 2);
        $this->assertDatabaseHas('historique_statuts', [
            'colis_id' => $commande->colis->first()->id,
            'ancien_statut' => null,
            'nouveau_statut' => 'CREE',
            'user_id' => $agent->id,
        ]);
    }

    public function test_un_client_ne_peut_pas_commander_au_nom_d_un_autre(): void
    {
        $moi = Client::factory()->create();
        $autre = Client::factory()->create();

        $this->actingAs($moi->user)
            ->post(route('commandes.store'), $this->donnees(['client_id' => $autre->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame($moi->id, Commande::firstOrFail()->client_id);
    }

    public function test_une_commande_sans_colis_ou_dans_une_zone_inactive_est_refusee(): void
    {
        $agent = User::factory()->agent()->create();
        $client = Client::factory()->create();

        $this->actingAs($agent)
            ->post(route('commandes.store'), $this->donnees(['client_id' => $client->id, 'colis' => []]))
            ->assertSessionHasErrors('colis');

        $zoneInactive = Zone::factory()->inactive()->create();

        $this->actingAs($agent)
            ->post(route('commandes.store'), $this->donnees(['client_id' => $client->id, 'zone_id' => $zoneInactive->id]))
            ->assertSessionHasErrors('zone_id');

        $this->assertDatabaseCount('commandes', 0);
    }

    public function test_un_colis_de_poids_nul_est_refuse(): void
    {
        $agent = User::factory()->agent()->create();
        $client = Client::factory()->create();
        $donnees = $this->donnees(['client_id' => $client->id]);
        $donnees['colis'][0]['poids'] = 0;

        $this->actingAs($agent)
            ->post(route('commandes.store'), $donnees)
            ->assertSessionHasErrors('colis.0.poids');
    }

    // ---------- Adresses ----------

    public function test_le_depart_est_toujours_l_agence_meme_si_une_autre_adresse_est_envoyee(): void
    {
        Parametre::create(['cle' => 'adresse_agence', 'valeur' => 'Agence Analakely, Antananarivo', 'description' => "Adresse de l'agence"]);
        $client = Client::factory()->create();

        $this->actingAs($client->user)
            ->post(route('commandes.store'), $this->donnees(['adresse_depart' => 'Chez moi, Ivandry']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Agence Analakely, Antananarivo', Commande::firstOrFail()->adresse_depart);
    }

    public function test_sans_parametre_le_depart_prend_une_valeur_par_defaut(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($client->user)->post(route('commandes.store'), $this->donnees())->assertSessionHasNoErrors();

        $this->assertSame('Agence principale', Commande::firstOrFail()->adresse_depart);
    }

    public function test_l_adresse_de_livraison_est_obligatoire(): void
    {
        $client = Client::factory()->create();
        $donnees = $this->donnees();
        unset($donnees['adresse_destination']);

        $this->actingAs($client->user)
            ->post(route('commandes.store'), $donnees)
            ->assertSessionHasErrors('adresse_destination');

        $this->assertDatabaseCount('commandes', 0);
    }

    public function test_le_personnel_peut_indiquer_un_point_de_prise_en_charge_different_de_l_agence(): void
    {
        Parametre::create(['cle' => 'adresse_agence', 'valeur' => 'Agence Analakely, Antananarivo', 'description' => "Adresse de l'agence"]);
        $agent = User::factory()->agent()->create();
        $client = Client::factory()->create();

        $this->actingAs($agent)
            ->post(route('commandes.store'), $this->donnees(['client_id' => $client->id, 'adresse_depart' => '12 rue Rabe, Isoraka']))
            ->assertSessionHasNoErrors();

        $this->assertSame('12 rue Rabe, Isoraka', Commande::firstOrFail()->adresse_depart);
    }

    public function test_le_personnel_doit_indiquer_un_depart(): void
    {
        $agent = User::factory()->agent()->create();
        $client = Client::factory()->create();
        $donnees = $this->donnees(['client_id' => $client->id]);
        unset($donnees['adresse_depart']);

        $this->actingAs($agent)->post(route('commandes.store'), $donnees)->assertSessionHasErrors('adresse_depart');
    }

    // ---------- Accès ----------

    /** Cas de test n° 12 du cahier des charges. */
    public function test_un_client_ne_peut_pas_consulter_la_commande_d_un_autre_client(): void
    {
        $moi = Client::factory()->create();
        $commandeDeLAutre = $this->commandeAvecColis();
        $maCommande = $this->commandeAvecColis(attributs: ['client_id' => $moi->id]);

        $this->actingAs($moi->user)->get(route('commandes.show', $maCommande))->assertOk();

        // En changeant l'identifiant dans l'URL : la commande « n'existe pas » pour lui
        $this->actingAs($moi->user)->get(route('commandes.show', $commandeDeLAutre))->assertNotFound();
        $this->actingAs($moi->user)->get(route('colis.show', $commandeDeLAutre->colis->first()))->assertNotFound();
    }

    public function test_un_client_ne_peut_ni_modifier_ni_confirmer_ni_annuler(): void
    {
        $client = Client::factory()->create();
        $commande = $this->commandeAvecColis(CommandeStatut::EN_ATTENTE, 1, ['client_id' => $client->id]);

        $this->actingAs($client->user)->get(route('commandes.edit', $commande))->assertForbidden();
        $this->actingAs($client->user)->post(route('commandes.confirmer', $commande))->assertForbidden();
        $this->actingAs($client->user)->post(route('commandes.annuler', $commande))->assertForbidden();
    }

    public function test_un_livreur_n_a_pas_acces_aux_commandes(): void
    {
        $livreur = User::factory()->livreur()->create();

        $this->actingAs($livreur)->get(route('commandes.index'))->assertForbidden();
    }

    // ---------- Confirmation, annulation, modification ----------

    public function test_un_agent_confirme_une_commande_en_attente(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = $this->commandeAvecColis(CommandeStatut::EN_ATTENTE);

        $this->actingAs($agent)->post(route('commandes.confirmer', $commande))->assertSessionHasNoErrors();
        $this->assertSame(CommandeStatut::CONFIRMEE, $commande->fresh()->statut);

        // Une commande déjà confirmée ne peut pas l'être une seconde fois
        $this->actingAs($agent)->post(route('commandes.confirmer', $commande))->assertSessionHasErrors('commande');
    }

    public function test_une_commande_sans_colis_ne_peut_pas_etre_confirmee_avant_l_ajout_d_un_colis(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_ATTENTE, 'montant' => 0]);

        $this->actingAs($agent)->post(route('commandes.confirmer', $commande))->assertSessionHasErrors('commande');
        $this->assertSame(CommandeStatut::EN_ATTENTE, $commande->fresh()->statut);

        // L'agent enregistre le colis, puis la confirmation devient possible
        $this->actingAs($agent)
            ->post(route('commandes.colis.store', $commande), [
                'description' => 'Documents', 'poids' => 0.8, 'valeur_declaree' => 10000, 'fragile' => false,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($agent)->post(route('commandes.confirmer', $commande))->assertSessionHasNoErrors();
        $this->assertSame(CommandeStatut::CONFIRMEE, $commande->fresh()->statut);
        $this->assertGreaterThan(0, $commande->fresh()->montant);
    }

    public function test_l_annulation_annule_les_colis_et_ecrit_l_historique(): void
    {
        $agent = \App\Models\User::factory()->agent()->create();
        $commande = \App\Models\Commande::factory()->create(['statut' => \App\Enums\CommandeStatut::CONFIRMEE, 'montant' => 7000]);
        $colis = \App\Models\Colis::factory()->statut(\App\Enums\ColisStatut::CREE)->create(['commande_id' => $commande->id]);

        // Un paiement passé, même annulé, garde la trace de la commande : elle est annulée mais pas supprimée
        \App\Models\Paiement::factory()->annule()->create(['commande_id' => $commande->id, 'montant' => 7000]);

        $this->actingAs($agent)->post(route('commandes.annuler', $commande))->assertSessionHasNoErrors();

        $this->assertSame(\App\Enums\CommandeStatut::ANNULEE, $commande->fresh()->statut);
        $this->assertSame(\App\Enums\ColisStatut::ANNULE, $colis->fresh()->statut);
        $this->assertDatabaseHas('historique_statuts', ['colis_id' => $colis->id, 'nouveau_statut' => 'ANNULE', 'user_id' => $agent->id]);
    }

    public function test_l_annulation_est_refusee_si_un_colis_est_deja_en_transit(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = Commande::factory()
            ->has(Colis::factory()->statut(ColisStatut::EN_TRANSIT), 'colis')
            ->create(['statut' => CommandeStatut::EN_PREPARATION]);

        $this->actingAs($agent)->post(route('commandes.annuler', $commande))->assertSessionHasErrors('commande');

        $this->assertSame(CommandeStatut::EN_PREPARATION, $commande->fresh()->statut);
    }

    public function test_ajouter_un_colis_recalcule_le_montant(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = $this->commandeAvecColis(CommandeStatut::EN_ATTENTE, 1, ['montant' => 1]);

        $this->actingAs($agent)
            ->post(route('commandes.colis.store', $commande), [
                'description' => 'Livres', 'poids' => 3.2, 'valeur_declaree' => 20000, 'fragile' => false,
            ])
            ->assertSessionHasNoErrors();

        $this->assertCount(2, $commande->fresh()->colis);
        $this->assertGreaterThan(1, $commande->fresh()->montant);
    }

    public function test_une_commande_en_cours_de_traitement_n_est_plus_modifiable(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = $this->commandeAvecColis(CommandeStatut::EN_PREPARATION, 1);

        $this->actingAs($agent)
            ->post(route('commandes.colis.store', $commande), [
                'description' => 'Livres', 'poids' => 3.2, 'valeur_declaree' => 20000, 'fragile' => false,
            ])
            ->assertSessionHasErrors('commande');

        $this->actingAs($agent)
            ->put(route('commandes.update', $commande), [
                'zone_id' => $commande->zone_id,
                'adresse_depart' => 'A',
                'adresse_destination' => 'B',
                'type_livraison' => 'STANDARD',
                'priorite' => 'NORMALE',
            ])
            ->assertSessionHasErrors('commande');

        $this->assertCount(1, $commande->fresh()->colis);
    }
}