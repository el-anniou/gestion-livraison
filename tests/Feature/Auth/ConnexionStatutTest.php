<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnexionStatutTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_compte_inactif_ne_peut_pas_se_connecter(): void
    {
        $user = User::factory()->inactif()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
    }
}