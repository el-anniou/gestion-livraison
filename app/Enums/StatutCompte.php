<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum StatutCompte: string
{
    use ProvidesOptions;

    case ACTIF = 'ACTIF';
    case INACTIF = 'INACTIF';

    public function label(): string
    {
        return match ($this) {
            self::ACTIF => 'Actif',
            self::INACTIF => 'Inactif',
        };
    }
}