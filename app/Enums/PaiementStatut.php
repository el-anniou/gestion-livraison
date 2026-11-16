<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use App\Enums\Concerns\ProvidesOptions;

enum PaiementStatut: string
{
    use ProvidesOptions, HasTransitions;

    case EN_ATTENTE = 'EN_ATTENTE';
    case PAYE = 'PAYE';
    case PARTIEL = 'PARTIEL';
    case ANNULE = 'ANNULE';

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::PAYE => 'Payé',
            self::PARTIEL => 'Partiel',
            self::ANNULE => 'Annulé',
        };
    }

    public function transitionsAutorisees(): array
    {
        return match ($this) {
            self::EN_ATTENTE => [self::PAYE, self::ANNULE],
            self::PARTIEL => [self::PAYE, self::ANNULE],
            self::PAYE => [self::ANNULE],
            self::ANNULE => [],
        };
    }
}