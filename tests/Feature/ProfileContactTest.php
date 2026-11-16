<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileContactTest extends TestCase
{
    use RefreshDatabase;

    /** RM01 : un client doit conserver un contact valide. */
    public function test_un_client_ne_peut_pas_supprimer_son_telephone(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)
            ->patch('/profile', [
                'nom' => $client->nom,
                'prenom' => $client->prenom,
                'email' => $client->email,
                'telephone' => '',
            ])
            ->assertSessionHasErrors('telephone');
    }

    public function test_un_agent_peut_avoir_un_profil_sans_telephone(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)
            ->patch('/profile', [
                'nom' => $agent->nom,
                'prenom' => $agent->prenom,
                'email' => $agent->email,
                'telephone' => '',
            ])
            ->assertSessionHasNoErrors();
    }
}