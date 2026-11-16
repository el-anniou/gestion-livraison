<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Enums\StatutLivreur;
use App\Enums\TourneeStatut;
use App\Models\Client;
use App\Models\Livreur;
use App\Models\Tournee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GestionComptesTest extends TestCase
{
    use RefreshDatabase;

    private function donneesClient(array $surcharges = []): array
    {
        return array_merge([
            'nom' => 'Rakoto',
            'prenom' => 'Jean',
            'email' => 'jean.rakoto@exemple.test',
            'telephone' => '034 12 345 67',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'adresse' => '12 rue Rabe, Isoraka, Antananarivo',
            'statut' => 'ACTIF',
        ], $surcharges);
    }

    /** Données de modification d'un livreur existant, sans changer son mot de passe. */
    private function donneesLivreur(Livreur $livreur, array $surcharges = []): array
    {
        return array_merge([
            'nom' => $livreur->user->nom,
            'prenom' => $livreur->user->prenom,
            'email' => $livreur->user->email,
            'telephone' => $livreur->user->telephone,
            'type_vehicule' => 'MOTO',
            'numero_vehicule' => '1234 TBA',
            'statut' => 'ACTIF',
        ], $surcharges);
    }

    public function test_un_agent_cree_un_client_avec_son_compte(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)
            ->post(route('gestion.clients.store'), $this->donneesClient())
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'jean.rakoto@exemple.test')->firstOrFail();

        $this->assertSame(Role::CLIENT, $user->role);
        $this->assertSame(StatutCompte::ACTIF, $user->statut);
        $this->assertTrue(Hash::check('motdepasse123', $user->password));
        $this->assertSame('12 rue Rabe, Isoraka, Antananarivo', $user->client->adresse);
    }

    /** RM01 : un client doit avoir un téléphone valide. */
    public function test_un_client_sans_telephone_valide_est_refuse(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)
            ->post(route('gestion.clients.store'), $this->donneesClient(['telephone' => '']))
            ->assertSessionHasErrors('telephone');

        $this->actingAs($agent)
            ->post(route('gestion.clients.store'), $this->donneesClient(['telephone' => 'pas-un-numero']))
            ->assertSessionHasErrors('telephone');

        $this->assertDatabaseCount('clients', 0);
    }

    public function test_deux_comptes_ne_peuvent_pas_avoir_le_meme_email(): void
    {
        User::factory()->create(['email' => 'jean.rakoto@exemple.test']);
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)
            ->post(route('gestion.clients.store'), $this->donneesClient())
            ->assertSessionHasErrors('email');
    }

    public function test_desactiver_un_client_desactive_aussi_son_compte(): void
    {
        $agent = User::factory()->agent()->create();
        $client = Client::factory()->create();
        $user = $client->user;

        $this->actingAs($agent)
            ->put(route('gestion.clients.update', $client), [
                'nom' => $user->nom,
                'prenom' => $user->prenom,
                'email' => $user->email,
                'telephone' => $user->telephone,
                'adresse' => $client->adresse,
                'statut' => 'INACTIF',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatutCompte::INACTIF, $client->fresh()->statut);
        $this->assertSame(StatutCompte::INACTIF, $user->fresh()->statut);
    }

    public function test_les_livreurs_et_les_clients_n_ont_pas_acces_a_la_gestion(): void
    {
        foreach (['livreur', 'client'] as $role) {
            $utilisateur = User::factory()->{$role}()->create();

            $this->actingAs($utilisateur)->get(route('gestion.clients.index'))->assertForbidden();
            $this->actingAs($utilisateur)->get(route('gestion.livreurs.index'))->assertForbidden();
        }
    }

    public function test_la_creation_d_un_livreur_inactif_cree_un_compte_inactif(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)
            ->post(route('gestion.livreurs.store'), [
                'nom' => 'Andry',
                'prenom' => 'Hery',
                'email' => 'hery.andry@exemple.test',
                'telephone' => '033 22 111 00',
                'password' => 'motdepasse123',
                'password_confirmation' => 'motdepasse123',
                'type_vehicule' => 'MOTO',
                'numero_vehicule' => '5678 TAB',
                'statut' => 'INACTIF',
            ])
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'hery.andry@exemple.test')->firstOrFail();

        $this->assertSame(Role::LIVREUR, $user->role);
        $this->assertSame(StatutCompte::INACTIF, $user->statut);
        $this->assertSame(StatutLivreur::INACTIF, $user->livreur->statut);
        $this->assertSame(now()->toDateString(), $user->livreur->date_inscription->toDateString());
    }

    public function test_un_livreur_avec_une_tournee_active_ne_peut_pas_etre_desactive(): void
    {
        $agent = User::factory()->agent()->create();
        $livreur = Livreur::factory()->create();
        Tournee::factory()->statut(TourneeStatut::PLANIFIEE)->create(['livreur_id' => $livreur->id]);

        $this->actingAs($agent)
            ->put(route('gestion.livreurs.update', $livreur), $this->donneesLivreur($livreur, ['statut' => 'INACTIF']))
            ->assertSessionHasErrors('statut');

        $this->assertSame(StatutLivreur::ACTIF, $livreur->fresh()->statut);
    }

    public function test_la_recherche_de_clients_filtre_par_telephone(): void
    {
        $agent = User::factory()->agent()->create();

        $a = User::factory()->client()->create(['telephone' => '032 11 111 11']);
        $b = User::factory()->client()->create(['telephone' => '034 99 999 99']);
        Client::factory()->create(['user_id' => $a->id]);
        Client::factory()->create(['user_id' => $b->id]);

        $this->actingAs($agent)
            ->get(route('gestion.clients.index', ['q' => '99 999']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Gestion/Clients/Index')
                ->has('clients.data', 1)
                ->where('clients.data.0.telephone', '034 99 999 99'));
    }
}