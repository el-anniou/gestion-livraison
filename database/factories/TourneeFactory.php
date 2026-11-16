<?php

namespace Database\Factories;

use App\Enums\TourneeStatut;
use App\Models\Livreur;
use App\Models\Tournee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tournee>
 */
class TourneeFactory extends Factory
{
    public function definition(): array
    {
        $creneau = fake()->randomElement([
            ['08:00:00', '12:00:00'],
            ['13:00:00', '17:00:00'],
        ]);

        return [
            'livreur_id' => Livreur::factory(),
            'cree_par' => User::factory()->agent(),
            'date_tournee' => fake()->dateTimeBetween('-30 days', '+7 days')->format('Y-m-d'),
            'heure_depart' => $creneau[0],
            'heure_fin' => $creneau[1],
            'statut' => TourneeStatut::PLANIFIEE,
        ];
    }

    public function statut(TourneeStatut $statut): static
    {
        return $this->state(fn () => ['statut' => $statut]);
    }

    public function aLaDate(string $date): static
    {
        return $this->state(fn () => ['date_tournee' => $date]);
    }

    public function creneau(string $depart, string $fin): static
    {
        return $this->state(fn () => ['heure_depart' => $depart, 'heure_fin' => $fin]);
    }
}