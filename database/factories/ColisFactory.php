<?php

namespace Database\Factories;

use App\Enums\ColisStatut;
use App\Models\Colis;
use App\Models\Commande;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Colis>
 */
class ColisFactory extends Factory
{
    public function definition(): array
    {
        return [
            'commande_id' => Commande::factory(),
            'description' => fake()->randomElement([
                'Documents', 'Vêtements', 'Téléphone portable', 'Pièces détachées',
                'Produits alimentaires', 'Livres', 'Matériel informatique',
                'Médicaments', 'Chaussures', 'Cadeau',
            ]),
            'poids' => fake()->randomFloat(2, 0.2, 12),
            'longueur' => fake()->randomFloat(2, 10, 80),
            'largeur' => fake()->randomFloat(2, 10, 60),
            'hauteur' => fake()->randomFloat(2, 5, 50),
            'valeur_declaree' => fake()->numberBetween(5, 300) * 1000,
            'fragile' => fake()->boolean(20),
            'statut' => ColisStatut::CREE,
        ];
    }

    public function statut(ColisStatut $statut): static
    {
        return $this->state(fn () => ['statut' => $statut]);
    }

    public function pesant(float $kg): static
    {
        return $this->state(fn () => ['poids' => $kg]);
    }
}