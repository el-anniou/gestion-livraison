<?php

namespace Database\Factories;

use App\Enums\StatutLivreur;
use App\Enums\TypeVehicule;
use App\Models\Livreur;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Livreur>
 */
class LivreurFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->livreur(),
            'type_vehicule' => fake()->randomElement(TypeVehicule::cases()),
            'numero_vehicule' => fake()->numerify('####') . ' ' . strtoupper(fake()->lexify('???')),
            'statut' => StatutLivreur::ACTIF,
            'date_inscription' => fake()->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
        ];
    }

    public function inactif(): static
    {
        return $this->state(fn () => ['statut' => StatutLivreur::INACTIF]);
    }

    public function indisponible(): static
    {
        return $this->state(fn () => ['statut' => StatutLivreur::INDISPONIBLE]);
    }
}