<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum CommandeStatut: string
{
    use ProvidesOptions;

    case EN_ATTENTE = 'EN_ATTENTE';
    case CONFIRMEE = 'CONFIRMEE';
    case EN_PREPARATION = 'EN_PREPARATION';
    case EN_LIVRAISON = 'EN_LIVRAISON';
    case LIVREE = 'LIVREE';
    case ANNULEE = 'ANNULEE';

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::CONFIRMEE => 'Confirmée',
            self::EN_PREPARATION => 'En préparation',
            self::EN_LIVRAISON => 'En livraison',
            self::LIVREE => 'Livrée',
            self::ANNULEE => 'Annulée',
        };
    }

    /** RM09 et règle D5 : commande au moins confirmée, jamais annulée. */
    public function permetAffectation(): bool
    {
        return in_array($this, [self::CONFIRMEE, self::EN_PREPARATION, self::EN_LIVRAISON], true);
    }

        /** Un paiement peut être enregistré une fois les colis pris en charge par l'agence. */
    public function permetEncaissement(): bool
    {
        return in_array($this, [self::EN_PREPARATION, self::EN_LIVRAISON, self::LIVREE], true);
    }
}