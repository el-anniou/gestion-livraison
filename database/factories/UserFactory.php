<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nom' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'telephone' => fake()->randomElement(['032', '033', '034', '037', '038', '039'])
                . fake()->numerify(' ## ### ##'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => Role::CLIENT,
            'statut' => StatutCompte::ACTIF,
        ];
    }

    public function administrateur(): static
    {
        return $this->state(fn () => ['role' => Role::ADMINISTRATEUR]);
    }

    public function agent(): static
    {
        return $this->state(fn () => ['role' => Role::AGENT]);
    }

    public function livreur(): static
    {
        return $this->state(fn () => ['role' => Role::LIVREUR]);
    }

    public function client(): static
    {
        return $this->state(fn () => ['role' => Role::CLIENT]);
    }

    public function inactif(): static
    {
        return $this->state(fn () => ['statut' => StatutCompte::INACTIF]);
    }
        public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}