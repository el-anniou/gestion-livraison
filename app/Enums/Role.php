<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum Role: string
{
    use ProvidesOptions;

    case ADMINISTRATEUR = 'ADMINISTRATEUR';
    case AGENT = 'AGENT';
    case LIVREUR = 'LIVREUR';
    case CLIENT = 'CLIENT';

    public function label(): string
    {
        return match ($this) {
            self::ADMINISTRATEUR => 'Administrateur',
            self::AGENT => 'Agent',
            self::LIVREUR => 'Livreur',
            self::CLIENT => 'Client',
        };
    }
}