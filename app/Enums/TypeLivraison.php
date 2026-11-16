<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum TypeLivraison: string
{
    use ProvidesOptions;

    case STANDARD = 'STANDARD';
    case EXPRESS = 'EXPRESS';

    public function label(): string
    {
        return match ($this) {
            self::STANDARD => 'Standard',
            self::EXPRESS => 'Express',
        };
    }
}