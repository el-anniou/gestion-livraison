<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProfilSansSuppressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_route_de_suppression_du_compte_n_existe_plus(): void
    {
        $this->assertFalse(
            Route::has('profile.destroy'),
            'La route profile.destroy existe encore : retirez la ligne correspondante de routes/web.php.'
        );
    }

    public function test_aucun_role_ne_peut_supprimer_son_propre_compte(): void
    {
        foreach (['administrateur', 'agent', 'client', 'livreur'] as $role) {
            $user = User::factory()->{$role}()->create(['password' => bcrypt('password')]);

            // Même avec le bon mot de passe et en forçant la requête
            $reponse = $this->actingAs($user)->delete('/profile', ['password' => 'password']);

            $this->assertGreaterThanOrEqual(
                400,
                $reponse->getStatusCode(),
                "{$role} : la requête de suppression a abouti (statut {$reponse->getStatusCode()})."
            );
            $this->assertModelExists($user);
        }
    }

    public function test_la_page_mon_profil_reste_accessible_a_tous_les_roles(): void
    {
        foreach (['administrateur', 'agent', 'client', 'livreur'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())->get(route('profile.edit'))->assertOk();
        }
    }
}