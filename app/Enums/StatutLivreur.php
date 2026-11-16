<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum StatutLivreur: string
{
    use ProvidesOptions;

    case ACTIF = 'ACTIF';
    case INACTIF = 'INACTIF';
    case INDISPONIBLE = 'INDISPONIBLE';

    public function label(): string
    {
        return match ($this) {
            self::ACTIF => 'Actif',
            self::INACTIF => 'Inactif',
            self::INDISPONIBLE => 'Indisponible',
        };
    }

    /** RM02 : seul un livreur ACTIF peut recevoir une affectation. */
    public function peutRecevoirAffectation(): bool
    {
        return $this === self::ACTIF;
    }
}