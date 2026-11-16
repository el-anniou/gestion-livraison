<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PageConnexionTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_de_connexion_s_affiche(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login')->has('canResetPassword'));
    }

    public function test_un_compte_desactive_voit_son_message_sur_la_page_de_connexion(): void
    {
        $user = User::factory()->agent()->create(['password' => bcrypt('MotDePasse2026')]);
        $user->forceFill(['statut' => 'INACTIF'])->save();

        $this->from(route('login'))
            ->post(route('login'), ['email' => $user->email, 'password' => 'MotDePasse2026'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}