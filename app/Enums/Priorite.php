<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum Priorite: string
{
    use ProvidesOptions;

    case NORMALE = 'NORMALE';
    case URGENTE = 'URGENTE';

    public function label(): string
    {
        return match ($this) {
            self::NORMALE => 'Normale',
            self::URGENTE => 'Urgente',
        };
    }
}