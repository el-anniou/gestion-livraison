<?php

namespace App\Models\Concerns;

use App\Services\ReferenceGenerator;

/**
 * Donne une référence unique à chaque enregistrement créé.
 * Le modèle déclare son préfixe : const PREFIXE_REFERENCE = 'COL';
 */
trait GenereReference
{
    protected static function bootGenereReference(): void
    {
        static::creating(function ($modele) {
            if (empty($modele->reference)) {
                $modele->reference = app(ReferenceGenerator::class)
                    ->suivante(static::PREFIXE_REFERENCE);
            }
        });
    }
}