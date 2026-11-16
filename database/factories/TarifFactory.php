<?php

namespace Database\Factories;

use App\Models\Tarif;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tarif>
 */
class TarifFactory extends Factory
{
    public function definition(): array
    {
        return [
            'zone_id' => null,   // tarif général par défaut
            'poids_min' => 0,
            'poids_max' => 1,
            'prix' => 3000,
            'actif' => true,
        ];
    }

    public function tranche(float $min, float $max, int $prix): static
    {
        return $this->state(fn () => [
            'poids_min' => $min,
            'poids_max' => $max,
            'prix' => $prix,
        ]);
    }

    public function pourZone(Zone|int $zone): static
    {
        return $this->state(fn () => [
            'zone_id' => $zone instanceof Zone ? $zone->id : $zone,
        ]);
    }

    public function inactif(): static
    {
        return $this->state(fn () => ['actif' => false]);
    }
}