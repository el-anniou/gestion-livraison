<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use App\Enums\Concerns\ProvidesOptions;

enum ColisStatut: string
{
    use ProvidesOptions, HasTransitions;

    case CREE = 'CREE';
    case PRIS_EN_CHARGE = 'PRIS_EN_CHARGE';
    case EN_TRANSIT = 'EN_TRANSIT';
    case ARRIVE_AGENCE = 'ARRIVE_AGENCE';
    case EN_LIVRAISON = 'EN_LIVRAISON';
    case LIVRE = 'LIVRE';
    case ECHEC_LIVRAISON = 'ECHEC_LIVRAISON';
    case ANNULE = 'ANNULE';

    public function label(): string
    {
        return match ($this) {
            self::CREE => 'Créé',
            self::PRIS_EN_CHARGE => 'Pris en charge',
            self::EN_TRANSIT => 'En transit',
            self::ARRIVE_AGENCE => 'Arrivé à l\'agence',
            self::EN_LIVRAISON => 'En livraison',
            self::LIVRE => 'Livré',
            self::ECHEC_LIVRAISON => 'Échec de livraison',
            self::ANNULE => 'Annulé',
        };
    }

    /** Matrice des transitions autorisées (RM05 : LIVRE et ANNULE sont terminaux). */
    public function transitionsAutorisees(): array
    {
        return match ($this) {
            self::CREE => [self::PRIS_EN_CHARGE, self::ANNULE],
            self::PRIS_EN_CHARGE => [self::EN_TRANSIT, self::ANNULE],
            self::EN_TRANSIT => [self::ARRIVE_AGENCE, self::ANNULE],
            self::ARRIVE_AGENCE => [self::EN_LIVRAISON, self::ANNULE],
            self::EN_LIVRAISON => [self::LIVRE, self::ECHEC_LIVRAISON],
            self::ECHEC_LIVRAISON => [self::EN_LIVRAISON, self::ANNULE],
            self::LIVRE, self::ANNULE => [],
        };
    }

    /** Un colis n'est affectable à une tournée que dans ces deux états. */
    public function estAffectable(): bool
    {
        return in_array($this, [self::ARRIVE_AGENCE, self::ECHEC_LIVRAISON], true);
    }

        /** Étapes d'agence que le personnel peut faire franchir à la main. Au-delà, c'est le livreur qui agit. */
    public function etapeAgenceSuivante(): ?self
    {
        return match ($this) {
            self::CREE => self::PRIS_EN_CHARGE,
            self::PRIS_EN_CHARGE => self::EN_TRANSIT,
            self::EN_TRANSIT => self::ARRIVE_AGENCE,
            default => null,
        };
    }
}
