<?php

namespace Database\Factories;

use App\Enums\CommandeStatut;
use App\Enums\Priorite;
use App\Enums\TypeLivraison;
use App\Models\Client;
use App\Models\Commande;
use App\Models\User;
use App\Models\Zone;
use Database\Factories\Support\AdresseAleatoire;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Parametre;

/**
 * @extends Factory<Commande>
 */
class CommandeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'zone_id' => Zone::factory(),
            'cree_par' => User::factory()->agent(),
            'date_commande' => fake()->dateTimeBetween('-45 days', 'now'),
            
            'adresse_depart' => Parametre::valeur('adresse_agence', 'Agence de livraison, Analakely, Antananarivo'),
            
            'adresse_destination' => AdresseAleatoire::generer(),
            'type_livraison' => fake()->boolean(30) ? TypeLivraison::EXPRESS : TypeLivraison::STANDARD,
            'priorite' => fake()->boolean(20) ? Priorite::URGENTE : Priorite::NORMALE,
            // Montant de démonstration : remplacé par le calcul réel (TarificationService) en phase 6
            'montant' => fake()->numberBetween(4, 60) * 1000,
            'statut' => CommandeStatut::EN_ATTENTE,
        ];
    }

    public function statut(CommandeStatut $statut): static
    {
        return $this->state(fn () => ['statut' => $statut]);
    }

    public function annulee(): static
    {
        return $this->statut(CommandeStatut::ANNULEE);
    }

    public function express(): static
    {
        return $this->state(fn () => ['type_livraison' => TypeLivraison::EXPRESS]);
    }

    public function urgente(): static
    {
        return $this->state(fn () => ['priorite' => Priorite::URGENTE]);
    }
}