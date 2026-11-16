<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum TypeVehicule: string
{
    use ProvidesOptions;

    case MOTO = 'MOTO';
    case VOITURE = 'VOITURE';
    case CAMION = 'CAMION';
    case AUTRE = 'AUTRE';

    public function label(): string
    {
        return match ($this) {
            self::MOTO => 'Moto',
            self::VOITURE => 'Voiture',
            self::CAMION => 'Camion',
            self::AUTRE => 'Autre',
        };
    }
}