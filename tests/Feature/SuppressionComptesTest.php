<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\TourneeStatut;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Paiement;
use App\Models\Tournee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\AvecGrilleTarifaire;
use Tests\TestCase;

class SuppressionComptesTest extends TestCase
{
    use RefreshDatabase;
    use AvecGrilleTarifaire;

    private User $agent;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->agent = User::factory()->agent()->create();
        $this->admin = User::factory()->administrateur()->create();
    }

    private function commande(array $attributs, array $statutsColis = []): Commande
    {
        $commande = Commande::factory()->create($attributs);

        foreach ($statutsColis as $statut) {
            Colis::factory()->statut($statut)->create(['commande_id' => $commande->id]);
        }

        return $commande;
    }

    // ---------- A7 : une commande annulée est supprimée avec ses colis ----------

    public function test_annuler_une_commande_la_supprime_avec_ses_colis_et_leur_historique(): void
    {
        $commande = $this->commande(['statut' => CommandeStatut::CONFIRMEE, 'montant' => 7000], [ColisStatut::CREE, ColisStatut::CREE]);
        $colis = $commande->colis;

        $this->actingAs($this->agent)
            ->post(route('commandes.annuler', $commande))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('commandes.index'));

        $this->assertModelMissing($commande);

        foreach ($colis as $unColis) {
            $this->assertModelMissing($unColis);
            $this->assertDatabaseMissing('historique_statuts', ['colis_id' => $unColis->id]);
        }
    }

    public function test_une_commande_avec_un_paiement_passe_reste_annulee_et_visible(): void
    {
        $commande = $this->commande(['statut' => CommandeStatut::CONFIRMEE, 'montant' => 7000], [ColisStatut::CREE]);
        Paiement::factory()->annule()->create(['commande_id' => $commande->id, 'montant' => 7000]);

        $this->actingAs($this->agent)->post(route('commandes.annuler', $commande))->assertSessionHasNoErrors();

        $this->assertModelExists($commande);
        $this->assertSame(CommandeStatut::ANNULEE, $commande->fresh()->statut);
        $this->assertSame(ColisStatut::ANNULE, $commande->colis->first()->fresh()->statut);
    }

    public function test_annuler_le_dernier_colis_supprime_la_commande(): void
    {
        $commande = $this->commande(['statut' => CommandeStatut::CONFIRMEE, 'montant' => 7000], [ColisStatut::CREE, ColisStatut::CREE]);
        [$premier, $second] = $commande->colis->all();

        // Un colis annulé sur deux : la commande reste, avec son colis annulé
        $this->actingAs($this->agent)->post(route('colis.annuler', $premier))->assertSessionHasNoErrors();
        $this->assertModelExists($commande);
        $this->assertSame(ColisStatut::ANNULE, $premier->fresh()->statut);

        // Le dernier : la commande et tous ses colis disparaissent
        $this->actingAs($this->agent)
            ->post(route('colis.annuler', $second))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('commandes.index'));

        $this->assertModelMissing($commande);
        $this->assertModelMissing($premier);
        $this->assertModelMissing($second);
    }

    // ---------- A8 : suppression d'un client ----------

    public function test_un_agent_supprime_un_client_et_son_compte_est_anonymise(): void
    {
        $client = Client::factory()->create();
        $user = $client->user;
        $ancienEmail = $user->email;
        DB::table('sessions')->insert([
            'id' => 'session-client', 'user_id' => $user->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($this->agent)
            ->delete(route('gestion.clients.destroy', $client))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('gestion.clients.index'));

        $user->refresh();
        $this->assertSame('Compte', $user->prenom);
        $this->assertSame('supprimé', $user->nom);
        $this->assertNull($user->telephone);
        $this->assertNotSame($ancienEmail, $user->email);
        $this->assertNotNull($user->supprime_le);
        $this->assertSame('INACTIF', $user->statut->value);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);

        // Il ne peut plus se connecter, avec l'ancien e-mail
        auth()->logout();
        $this->post(route('login'), ['email' => $ancienEmail, 'password' => 'password'])->assertSessionHasErrors();
        $this->assertGuest();

        // Il a disparu de la liste et de la recherche
        $ids = collect($this->actingAs($this->agent)->get(route('gestion.clients.index'))->viewData('page')['props']['clients']['data'])->pluck('id');
        $this->assertFalse($ids->contains($client->id));
        $this->assertCount(0, $this->actingAs($this->agent)->getJson(route('gestion.clients.recherche', ['q' => 'supprimé']))->json());
    }

    public function test_un_client_avec_une_commande_en_livraison_ne_peut_pas_etre_supprime(): void
    {
        $client = Client::factory()->create();
        $this->commande(['client_id' => $client->id, 'statut' => CommandeStatut::EN_LIVRAISON, 'montant' => 5000], [ColisStatut::EN_LIVRAISON]);

        $this->actingAs($this->agent)
            ->delete(route('gestion.clients.destroy', $client))
            ->assertSessionHasErrors('suppression');

        $this->assertNull($client->user->fresh()->supprime_le);
    }

    public function test_les_commandes_non_terminees_du_client_sont_annulees_et_supprimees_les_livrees_restent(): void
    {
        $client = Client::factory()->create();
        $enAttente = $this->commande(['client_id' => $client->id, 'statut' => CommandeStatut::EN_ATTENTE, 'montant' => 0]);
        $confirmee = $this->commande(['client_id' => $client->id, 'statut' => CommandeStatut::CONFIRMEE, 'montant' => 7000], [ColisStatut::CREE]);
        $livree = $this->commande(['client_id' => $client->id, 'statut' => CommandeStatut::LIVREE, 'montant' => 5000], [ColisStatut::LIVRE]);

        $this->actingAs($this->agent)->delete(route('gestion.clients.destroy', $client))->assertSessionHasNoErrors();

        $this->assertModelMissing($enAttente);
        $this->assertModelMissing($confirmee);
        $this->assertModelExists($livree);
        $this->assertSame($client->id, $livree->fresh()->client_id);
        $this->assertNotNull($client->user->fresh()->supprime_le);
    }

    // ---------- A8 : suppression d'un livreur ----------

    public function test_un_agent_supprime_un_livreur_et_ses_tournees_planifiees_sont_annulees(): void
    {
        $livreur = Livreur::factory()->create();
        $planifiee = Tournee::factory()->create(['livreur_id' => $livreur->id, 'statut' => TourneeStatut::PLANIFIEE, 'date_tournee' => now()->addDay()->toDateString()]);
        $terminee = Tournee::factory()->create(['livreur_id' => $livreur->id, 'statut' => TourneeStatut::TERMINEE]);

        $this->actingAs($this->agent)
            ->delete(route('gestion.livreurs.destroy', $livreur))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('gestion.livreurs.index'));

        $this->assertSame(TourneeStatut::ANNULEE, $planifiee->fresh()->statut);
        $this->assertSame(TourneeStatut::TERMINEE, $terminee->fresh()->statut);
        $this->assertNotNull($livreur->user->fresh()->supprime_le);
        $this->assertSame('INACTIF', $livreur->fresh()->statut->value);

        $ids = collect($this->actingAs($this->agent)->get(route('gestion.livreurs.index'))->viewData('page')['props']['livreurs']['data'])->pluck('id');
        $this->assertFalse($ids->contains($livreur->id));
    }

    public function test_un_livreur_avec_une_tournee_en_cours_ne_peut_pas_etre_supprime(): void
    {
        $livreur = Livreur::factory()->create();
        $enCours = Tournee::factory()->create(['livreur_id' => $livreur->id, 'statut' => TourneeStatut::EN_COURS, 'date_tournee' => now()->toDateString()]);

        $this->actingAs($this->agent)
            ->delete(route('gestion.livreurs.destroy', $livreur))
            ->assertSessionHasErrors('suppression');

        $this->assertNull($livreur->user->fresh()->supprime_le);
        $this->assertSame(TourneeStatut::EN_COURS, $enCours->fresh()->statut);
    }

    // ---------- A8 : suppression d'un agent par l'administrateur ----------

    public function test_l_administrateur_supprime_un_agent_meme_avec_des_traces(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = Commande::factory()->create(['cree_par' => $agent->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.utilisateurs.destroy', $agent))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.utilisateurs.index'));

        // Le compte est anonymisé, la commande qu'il avait saisie reste, attribuée à « Compte supprimé »
        $this->assertNotNull($agent->fresh()->supprime_le);
        $this->assertModelExists($commande);
        $this->assertSame('supprimé', $commande->fresh()->createur->nom);

        $noms = collect($this->actingAs($this->admin)->get(route('admin.utilisateurs.index'))->viewData('page')['props']['utilisateurs']['data'])->pluck('id');
        $this->assertFalse($noms->contains($agent->id));
    }

    public function test_l_administrateur_ne_se_supprime_pas_lui_meme(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.utilisateurs.destroy', $this->admin))
            ->assertSessionHasErrors('suppression');

        $this->assertNull($this->admin->fresh()->supprime_le);
    }

    public function test_un_agent_ne_peut_pas_supprimer_un_compte_du_personnel(): void
    {
        $autre = User::factory()->agent()->create();

        $this->actingAs($this->agent)->delete(route('admin.utilisateurs.destroy', $autre))->assertForbidden();

        $this->assertNull($autre->fresh()->supprime_le);
    }

    public function test_une_commande_deja_a_l_agence_ne_bloque_pas_la_suppression_du_client_et_reste(): void
    {
        $client = Client::factory()->create();
        $commande = $this->commande(['client_id' => $client->id, 'statut' => CommandeStatut::EN_PREPARATION, 'montant' => 7000], [ColisStatut::ARRIVE_AGENCE]);
        $tournee = Tournee::factory()->create(['statut' => TourneeStatut::PLANIFIEE, 'date_tournee' => now()->addDay()->toDateString()]);
        $tournee->colis()->attach($commande->colis->pluck('id')->all());

        $this->actingAs($this->agent)->delete(route('gestion.clients.destroy', $client))->assertSessionHasNoErrors();

        // Le compte est supprimé (anonymisé)
        $this->assertNotNull($client->user->fresh()->supprime_le);

        // La commande est déjà prise en charge : elle ne peut pas être annulée, elle reste avec sa place dans la tournée
        $this->assertModelExists($commande);
        $this->assertSame(CommandeStatut::EN_PREPARATION, $commande->fresh()->statut);
        $this->assertDatabaseCount('tournee_details', 1);
    }
}