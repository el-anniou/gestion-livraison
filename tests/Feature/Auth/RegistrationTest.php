<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(array $surcharges = []): array
    {
        return array_merge([
            'prenom' => 'Miora',
            'nom' => 'Rasoanaivo',
            'email' => 'miora@exemple.test',
            'telephone' => '034 11 222 33',
            'adresse' => 'Isoraka, près de la poste',
            'password' => 'MotDePasse2026',
            'password_confirmation' => 'MotDePasse2026',
        ], $surcharges);
    }

    public function test_l_inscription_cree_un_client_actif_et_le_connecte(): void
    {
        $this->post(route('inscription.store'), $this->donnees())->assertRedirect(route('dashboard'));

        $user = User::where('email', 'miora@exemple.test')->firstOrFail();

        $this->assertTrue($user->aLeRole(Role::CLIENT));
        $this->assertSame('ACTIF', $user->statut->value);
        $this->assertSame('034 11 222 33', $user->telephone);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('MotDePasse2026', $user->password));

        $this->assertNotNull($user->client);
        $this->assertSame('Isoraka, près de la poste', $user->client->adresse);
        $this->assertSame('ACTIF', $user->client->statut->value);

        // Connecté, et son accueil s'affiche
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_on_ne_peut_pas_s_inscrire_avec_un_autre_role(): void
    {
        $this->post(route('inscription.store'), $this->donnees([
            'role' => 'ADMINISTRATEUR',
            'statut' => 'INACTIF',
            'email_verified_at' => null,
        ]))->assertRedirect(route('dashboard'));

        $user = User::where('email', 'miora@exemple.test')->firstOrFail();

        $this->assertTrue($user->aLeRole(Role::CLIENT));
        $this->assertFalse($user->aLeRole(Role::ADMINISTRATEUR, Role::AGENT, Role::LIVREUR));
        $this->assertSame('ACTIF', $user->statut->value);
    }

    public function test_l_inscription_est_validee(): void
    {
        User::factory()->create(['email' => 'pris@exemple.test']);

        $this->post(route('inscription.store'), $this->donnees(['email' => 'pris@exemple.test']))->assertSessionHasErrors('email');
        $this->post(route('inscription.store'), $this->donnees(['telephone' => '']))->assertSessionHasErrors('telephone');
        $this->post(route('inscription.store'), $this->donnees(['adresse' => '']))->assertSessionHasErrors('adresse');
        $this->post(route('inscription.store'), $this->donnees(['password' => 'court', 'password_confirmation' => 'court']))->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'miora@exemple.test']);
        $this->assertGuest();
    }

    public function test_l_adresse_e_mail_est_enregistree_en_minuscules(): void
    {
        $this->post(route('inscription.store'), $this->donnees(['email' => '  Miora@Exemple.TEST ']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'miora@exemple.test']);
    }

    public function test_un_utilisateur_connecte_ne_peut_pas_se_reinscrire(): void
    {
        $this->actingAs(User::factory()->client()->create())->get(route('inscription'))->assertRedirect();
    }
}