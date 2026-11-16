<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum MotifEchec: string
{
    use ProvidesOptions;

    case CLIENT_ABSENT = 'CLIENT_ABSENT';
    case ADRESSE_INTROUVABLE = 'ADRESSE_INTROUVABLE';
    case CLIENT_REFUSE = 'CLIENT_REFUSE';
    case TELEPHONE_INJOIGNABLE = 'TELEPHONE_INJOIGNABLE';
    case AUTRE = 'AUTRE';

    public function label(): string
    {
        return match ($this) {
            self::CLIENT_ABSENT => 'Client absent',
            self::ADRESSE_INTROUVABLE => 'Adresse introuvable',
            self::CLIENT_REFUSE => 'Client a refusé',
            self::TELEPHONE_INJOIGNABLE => 'Téléphone injoignable',
            self::AUTRE => 'Autre',
        };
    }
}