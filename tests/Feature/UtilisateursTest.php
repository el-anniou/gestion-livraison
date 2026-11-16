<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Models\Commande;
use App\Models\User;
use App\Services\UtilisateurService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UtilisateursTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->administrateur()->create();
    }

    private function donnees(array $surcharges = []): array
    {
        return array_merge([
            'nom' => 'Rasoanaivo',
            'prenom' => 'Miora',
            'email' => 'miora@gestion.test',
            'telephone' => '034 11 222 33',
            'role' => 'AGENT',
            'password' => 'MotDePasse2026',
            'password_confirmation' => 'MotDePasse2026',
        ], $surcharges);
    }

    private function agent(array $attributs = []): User
    {
        return User::factory()->agent()->create($attributs);
    }

    // ---------- Accès : U1, U2 ----------

    public function test_seul_l_administrateur_accede_a_la_gestion_des_utilisateurs(): void
    {
        $this->actingAs($this->admin)->get(route('admin.utilisateurs.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.utilisateurs.create'))->assertOk();

        foreach (['agent', 'client', 'livreur'] as $role) {
            $acteur = User::factory()->{$role}()->create();

            $this->actingAs($acteur)->get(route('admin.utilisateurs.index'))->assertForbidden();
            $this->actingAs($acteur)->post(route('admin.utilisateurs.store'), $this->donnees())->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'miora@gestion.test']);
    }

    public function test_la_liste_ne_montre_que_le_personnel_et_se_filtre(): void
    {
        $agent = $this->agent(['nom' => 'Zafy']);
        User::factory()->client()->create(['nom' => 'Clientnom']);
        User::factory()->livreur()->create(['nom' => 'Livreurnom']);

        $noms = fn (array $filtre = []) => collect(
            $this->actingAs($this->admin)->get(route('admin.utilisateurs.index', $filtre))->viewData('page')['props']['utilisateurs']['data']
        )->pluck('nom')->all();

        $tous = $noms();
        $this->assertContains('Zafy', $tous);
        $this->assertNotContains('Clientnom', $tous);
        $this->assertNotContains('Livreurnom', $tous);

        $this->assertSame(['Zafy'], $noms(['q' => 'Zaf']));
        $this->assertSame(['Zafy'], $noms(['role' => 'AGENT']));
        $this->assertNotContains('Zafy', $noms(['role' => 'ADMINISTRATEUR']));
    }

    public function test_un_client_ou_un_livreur_n_existe_pas_pour_cet_ecran(): void
    {
        foreach ([User::factory()->client()->create(), User::factory()->livreur()->create()] as $autre) {
            $this->actingAs($this->admin)->get(route('admin.utilisateurs.edit', $autre))->assertNotFound();
            $this->actingAs($this->admin)->delete(route('admin.utilisateurs.destroy', $autre))->assertNotFound();
            $this->actingAs($this->admin)
                ->post(route('admin.utilisateurs.statut', $autre), ['statut' => 'INACTIF'])
                ->assertNotFound();
        }
    }

    // ---------- Création : U3, U6 ----------

    public function test_l_administrateur_cree_un_agent_qui_peut_se_connecter(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.utilisateurs.store'), $this->donnees())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.utilisateurs.index'));

        $agent = User::where('email', 'miora@gestion.test')->firstOrFail();

        $this->assertTrue($agent->aLeRole(Role::AGENT));
        $this->assertTrue(Hash::check('MotDePasse2026', $agent->password));
        $this->assertNotNull($agent->email_verified_at);

        // Il se connecte réellement avec ce mot de passe
        auth()->logout();
        $this->post(route('login'), ['email' => 'miora@gestion.test', 'password' => 'MotDePasse2026'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($agent);
    }

    public function test_les_roles_client_et_livreur_ne_s_attribuent_pas_ici(): void
    {
        foreach (['CLIENT', 'LIVREUR', 'SUPERUTILISATEUR'] as $role) {
            $this->actingAs($this->admin)
                ->post(route('admin.utilisateurs.store'), $this->donnees(['role' => $role]))
                ->assertSessionHasErrors('role');
        }

        $this->assertDatabaseMissing('users', ['email' => 'miora@gestion.test']);
    }

    public function test_la_creation_est_validee(): void
    {
        $existant = $this->agent();

        $this->actingAs($this->admin)
            ->post(route('admin.utilisateurs.store'), $this->donnees(['email' => $existant->email]))
            ->assertSessionHasErrors('email');

        $this->actingAs($this->admin)
            ->post(route('admin.utilisateurs.store'), $this->donnees(['password' => 'court', 'password_confirmation' => 'court']))
            ->assertSessionHasErrors('password');

        $this->actingAs($this->admin)
            ->post(route('admin.utilisateurs.store'), $this->donnees(['password_confirmation' => 'Autre']))
            ->assertSessionHasErrors('password');

        $this->actingAs($this->admin)
            ->post(route('admin.utilisateurs.store'), $this->donnees(['telephone' => 'abc']))
            ->assertSessionHasErrors('telephone');

        // Le téléphone reste facultatif pour le personnel
        $this->actingAs($this->admin)
            ->post(route('admin.utilisateurs.store'), $this->donnees(['telephone' => null]))
            ->assertSessionHasNoErrors();
    }

    // ---------- Modification : U5, U6 ----------

    public function test_modifier_un_compte_sans_mot_de_passe_conserve_l_ancien(): void
    {
        $agent = $this->agent(['password' => Hash::make('AncienMotDePasse1')]);

        $this->actingAs($this->admin)
            ->put(route('admin.utilisateurs.update', $agent), $this->donnees([
                'email' => $agent->email, 'nom' => 'Nouveau', 'password' => '', 'password_confirmation' => '',
            ]))
            ->assertSessionHasNoErrors();

        $agent->refresh();
        $this->assertSame('Nouveau', $agent->nom);
        $this->assertTrue(Hash::check('AncienMotDePasse1', $agent->password));

        // Avec un nouveau mot de passe : il est remplacé
        $this->actingAs($this->admin)
            ->put(route('admin.utilisateurs.update', $agent), $this->donnees(['email' => $agent->email]))
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('MotDePasse2026', $agent->fresh()->password));
    }

    public function test_l_administrateur_change_le_role_d_un_autre_compte_mais_pas_le_sien(): void
    {
        $agent = $this->agent();

        $this->actingAs($this->admin)
            ->put(route('admin.utilisateurs.update', $agent), $this->donnees(['email' => $agent->email, 'role' => 'ADMINISTRATEUR']))
            ->assertSessionHasNoErrors();
        $this->assertTrue($agent->fresh()->aLeRole(Role::ADMINISTRATEUR));

        // U5 : son propre rôle ne change pas, même s'il en reste un autre
        $this->actingAs($this->admin)
            ->put(route('admin.utilisateurs.update', $this->admin), $this->donnees(['email' => $this->admin->email, 'role' => 'AGENT']))
            ->assertSessionHasErrors('role');
        $this->assertTrue($this->admin->fresh()->aLeRole(Role::ADMINISTRATEUR));

        // Mais il peut modifier ses autres informations en gardant son rôle
        $this->actingAs($this->admin)
            ->put(route('admin.utilisateurs.update', $this->admin), $this->donnees([
                'email' => $this->admin->email, 'role' => 'ADMINISTRATEUR', 'nom' => 'Rabe', 'password' => '', 'password_confirmation' => '',
            ]))
            ->assertSessionHasNoErrors();
        $this->assertSame('Rabe', $this->admin->fresh()->nom);
    }

    // ---------- Statut : U4, U5, U7 ----------

    public function test_desactiver_un_compte_ferme_ses_sessions_et_il_se_reactive(): void
    {
        $agent = $this->agent();
        DB::table('sessions')->insert([
            'id' => 'session-agent', 'user_id' => $agent->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.utilisateurs.statut', $agent), ['statut' => 'INACTIF'])
            ->assertSessionHasNoErrors();

        $this->assertSame('INACTIF', $agent->fresh()->statut->value);
        $this->assertDatabaseMissing('sessions', ['user_id' => $agent->id]);

        $this->actingAs($this->admin)
            ->post(route('admin.utilisateurs.statut', $agent), ['statut' => 'ACTIF'])
            ->assertSessionHasNoErrors();
        $this->assertSame('ACTIF', $agent->fresh()->statut->value);
    }

    public function test_on_ne_modifie_pas_son_propre_statut(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.utilisateurs.statut', $this->admin), ['statut' => 'INACTIF'])
            ->assertSessionHasErrors('statut');

        $this->assertSame('ACTIF', $this->admin->fresh()->statut->value);
    }

    public function test_un_administrateur_peut_en_desactiver_un_autre_tant_qu_il_en_reste_un_actif(): void
    {
        $autre = User::factory()->administrateur()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.utilisateurs.statut', $autre), ['statut' => 'INACTIF'])
            ->assertSessionHasNoErrors();

        $this->assertSame('INACTIF', $autre->fresh()->statut->value);
    }

    /** U4 : la règle protège aussi contre un acteur qui n'est plus actif (cas atteint par deux actions simultanées). */
    public function test_le_dernier_administrateur_actif_est_protege_par_le_service(): void
    {
        $service = app(UtilisateurService::class);
        $inactif = User::factory()->administrateur()->create(['statut' => StatutCompte::INACTIF]);

        foreach ([
            fn () => $service->changerStatut($this->admin, StatutCompte::INACTIF, $inactif),
            fn () => $service->supprimer($this->admin, $inactif),
            fn () => $service->modifier($this->admin, [
                'nom' => 'X', 'prenom' => 'Y', 'email' => $this->admin->email, 'role' => 'AGENT',
            ], $inactif),
        ] as $action) {
            try {
                $action();
                $this->fail('La règle du dernier administrateur actif n\'a pas été appliquée.');
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }

        $this->assertTrue($this->admin->fresh()->aLeRole(Role::ADMINISTRATEUR));
        $this->assertSame('ACTIF', $this->admin->fresh()->statut->value);
    }

    // ---------- Suppression : U8 ----------

    // ---------- U9 : compte désactivé = déconnecté ----------
    public function test_un_compte_desactive_est_deconnecte_a_sa_prochaine_requete(): void
    {
        $agent = $this->agent();

        $this->actingAs($agent)->get(route('dashboard'))->assertOk();

        // forceFill : le statut ne fait pas partie des champs modifiables en masse de User
        $agent->forceFill(['statut' => StatutCompte::INACTIF->value])->save();

        $this->actingAs($agent->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}