<?php

namespace Database\Factories\Support;

class AdresseAleatoire
{
    private const QUARTIERS = [
        'Analakely', 'Ankorondrano', 'Ivandry', 'Isoraka', 'Behoririka',
        'Ambohijatovo', 'Tsaralalana', 'Anosy', '67 Ha', 'Ambatobe',
        'Andraharo', 'Antanimena', 'Ampasampito', 'Itaosy', 'Ankadifotsy',
    ];

    /** Exemple : « 24 rue Rakoto, Isoraka, Antananarivo ». */
    public static function generer(): string
    {
        return fake()->numberBetween(1, 120)
            . ' rue ' . fake()->lastName()
            . ', ' . fake()->randomElement(self::QUARTIERS)
            . ', Antananarivo';
    }
}