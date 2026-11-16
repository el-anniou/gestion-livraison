<?php

namespace Database\Factories;

use App\Enums\ModePaiement;
use App\Enums\PaiementStatut;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Paiement>
 */
class PaiementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'commande_id' => Commande::factory(),
            'saisi_par' => User::factory()->livreur(),
            // RM07 : le paiement est égal au montant de la commande
            'montant' => fn (array $attributes) => Commande::find($attributes['commande_id'])->montant,
            'mode_paiement' => fake()->randomElement(ModePaiement::cases()),
            'date_paiement' => fake()->dateTimeBetween('-30 days', 'now'),
            'statut' => PaiementStatut::PAYE,
        ];
    }

    public function annule(): static
    {
        return $this->state(fn () => ['statut' => PaiementStatut::ANNULE]);
    }
}