<?php

namespace Database\Factories;

use App\Enums\StatutCompte;
use App\Models\Client;
use App\Models\User;
use Database\Factories\Support\AdresseAleatoire;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->client(),
            'adresse' => AdresseAleatoire::generer(),
            'statut' => StatutCompte::ACTIF,
        ];
    }

    public function inactif(): static
    {
        return $this->state(fn () => ['statut' => StatutCompte::INACTIF]);
    }
}