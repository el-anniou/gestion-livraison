<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use App\Enums\Concerns\ProvidesOptions;
use App\Enums\TourneeStatut;

enum TourneeStatut: string
{
    use ProvidesOptions, HasTransitions;

    case PLANIFIEE = 'PLANIFIEE';
    case EN_COURS = 'EN_COURS';
    case TERMINEE = 'TERMINEE';
    case ANNULEE = 'ANNULEE';

    public function label(): string
    {
        return match ($this) {
            self::PLANIFIEE => 'Planifiée',
            self::EN_COURS => 'En cours',
            self::TERMINEE => 'Terminée',
            self::ANNULEE => 'Annulée',
        };
    }

    public function transitionsAutorisees(): array
    {
        return match ($this) {
            self::PLANIFIEE => [self::EN_COURS, self::ANNULEE],
            self::EN_COURS => [self::TERMINEE],
            self::TERMINEE, self::ANNULEE => [],
        };
    }

    /** RM10 : seules les tournées actives comptent dans le contrôle de chevauchement. */
    public function estActive(): bool
    {
        return in_array($this, [self::PLANIFIEE, self::EN_COURS], true);
    }

    /** RM03 : une tournée « valide » pour recevoir un colis. */
    public function accepteDesColis(): bool
    {
        return $this === self::PLANIFIEE;
    }

        /** Vrai si le livreur a une tournée planifiée ou en cours. */
    public function aUneTourneeActive(): bool
    {
        return $this->tournees()
            ->whereIn('statut', [TourneeStatut::PLANIFIEE->value, TourneeStatut::EN_COURS->value])
            ->exists();
    }
}