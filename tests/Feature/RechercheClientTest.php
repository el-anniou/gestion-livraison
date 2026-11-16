<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RechercheClientTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->agent = User::factory()->agent()->create();
    }

    private function client(array $user = [], array $client = []): Client
    {
        $compte = User::factory()->client()->create($user);

        return Client::factory()->create(array_merge(['user_id' => $compte->id], $client));
    }

    public function test_la_recherche_trouve_par_nom_prenom_telephone_ou_email(): void
    {
        $cherche = $this->client(['nom' => 'Rakotondrabe', 'prenom' => 'Hery', 'telephone' => '034 12 345 67', 'email' => 'hery.r@exemple.test']);
        $this->client(['nom' => 'Andriamanana', 'prenom' => 'Lalao', 'telephone' => '033 99 888 77']);

        foreach (['Rakoto', 'Hery', '12 345', 'hery.r@'] as $terme) {
            $reponse = $this->actingAs($this->agent)->getJson(route('gestion.clients.recherche', ['q' => $terme]))->assertOk();

            $this->assertCount(1, $reponse->json(), "Terme « {$terme} »");
            $this->assertSame($cherche->id, $reponse->json('0.id'));
        }
    }

    public function test_la_recherche_exclut_les_clients_inactifs_et_limite_a_dix_resultats(): void
    {
        $this->client(['nom' => 'Inactif'], ['statut' => 'INACTIF']);
        foreach (range(1, 12) as $i) {
            $this->client(['nom' => 'Dupont' . $i]);
        }

        $this->assertCount(0, $this->actingAs($this->agent)->getJson(route('gestion.clients.recherche', ['q' => 'Inactif']))->json());
        $this->assertCount(10, $this->actingAs($this->agent)->getJson(route('gestion.clients.recherche', ['q' => 'Dupont']))->json());

        // Sans terme : les 10 clients actifs les plus récents
        $this->assertCount(10, $this->actingAs($this->agent)->getJson(route('gestion.clients.recherche'))->json());
    }

    public function test_la_recherche_est_reservee_au_personnel(): void
    {
        foreach (['client', 'livreur'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())
                ->getJson(route('gestion.clients.recherche', ['q' => 'a']))
                ->assertForbidden();
        }

                // actingAs reste actif jusqu'à la fin du test : on se déconnecte pour jouer un visiteur anonyme
        auth()->logout();
        $this->getJson(route('gestion.clients.recherche'))->assertUnauthorized();
    }

    public function test_le_formulaire_de_commande_ne_charge_plus_la_liste_des_clients(): void
    {
        $this->client();

        $this->actingAs($this->agent)
            ->get(route('commandes.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Commandes/Form')->missing('clients'));
    }
}