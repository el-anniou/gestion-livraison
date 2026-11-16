<?php

namespace Database\Factories;

use App\Enums\StatutCompte;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Zone>
 */
class ZoneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nom' => 'Zone ' . fake()->unique()->bothify('??#'),
            'description' => fake()->sentence(8),
            'tarif_base' => fake()->randomElement([2000, 3000, 4000, 5000]),
            'statut' => StatutCompte::ACTIF,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['statut' => StatutCompte::INACTIF]);
    }
}