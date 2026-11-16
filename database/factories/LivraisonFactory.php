<?php

namespace Database\Factories;

use App\Enums\IssueLivraison;
use App\Enums\MotifEchec;
use App\Models\Colis;
use App\Models\Livraison;
use App\Models\Tournee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Livraison>
 */
class LivraisonFactory extends Factory
{
    public function definition(): array
    {
        // Par défaut : une livraison réussie, avec le nom du réceptionnaire (obligatoire)
        return [
            'colis_id' => Colis::factory(),
            'tournee_id' => Tournee::factory(),
            'issue' => IssueLivraison::SUCCES,
            'date_heure' => fake()->dateTimeBetween('-30 days', 'now'),
            'nom_receptionnaire' => fake()->name(),
            'commentaire' => fake()->optional(0.4)->sentence(6),
            'motif_echec' => null,
        ];
    }

    public function echec(?MotifEchec $motif = null): static
    {
        return $this->state(fn () => [
            'issue' => IssueLivraison::ECHEC,
            'nom_receptionnaire' => null,
            'motif_echec' => $motif ?? fake()->randomElement(MotifEchec::cases()),
        ]);
    }
}