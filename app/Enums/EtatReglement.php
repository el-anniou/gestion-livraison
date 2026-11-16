<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

/** État de règlement d'une commande : déduit de son paiement, jamais stocké. */
enum EtatReglement: string
{
    use ProvidesOptions;

    case NON_PAYEE = 'NON_PAYEE';
    case EN_ATTENTE = 'EN_ATTENTE';
    case PARTIELLE = 'PARTIELLE';
    case PAYEE = 'PAYEE';

    public function label(): string
    {
        return match ($this) {
            self::NON_PAYEE => 'Non payée',
            self::EN_ATTENTE => 'Paiement à valider',
            self::PARTIELLE => 'Partiellement payée',
            self::PAYEE => 'Payée',
        };
    }
}