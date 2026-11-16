<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum ModePaiement: string
{
    use ProvidesOptions;

    case ESPECES = 'ESPECES';
    case MOBILE_MONEY = 'MOBILE_MONEY';
    case CARTE = 'CARTE';
    case PAIEMENT_LIVRAISON = 'PAIEMENT_LIVRAISON';

    public function label(): string
    {
        return match ($this) {
            self::ESPECES => 'Espèces',
            self::MOBILE_MONEY => 'Mobile money',
            self::CARTE => 'Carte',
            self::PAIEMENT_LIVRAISON => 'Réglé à la livraison (moyen non précisé)',
        };
    }

        /** Seuls ces modes peuvent être annoncés puis vérifiés : des espèces sont reçues sur le moment. */
    public function peutEtreAVerifier(): bool
    {
        return in_array($this, [self::MOBILE_MONEY, self::CARTE], true);
    }
}