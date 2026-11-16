<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum IssueLivraison: string
{
    use ProvidesOptions;

    case SUCCES = 'SUCCES';
    case ECHEC = 'ECHEC';

    public function label(): string
    {
        return match ($this) {
            self::SUCCES => 'Succès',
            self::ECHEC => 'Échec',
        };
    }
}