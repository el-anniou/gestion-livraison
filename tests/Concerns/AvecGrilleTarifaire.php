<?php

namespace Tests\Concerns;

use App\Models\Tarif;

/**
 * Installe les tranches de poids générales de la démonstration.
 * Le calcul de prix (RM08) en exige dès qu'une commande a un colis : sans grille, il refuse de chiffrer.
 */
trait AvecGrilleTarifaire
{
    protected function setUpAvecGrilleTarifaire(): void
    {
        // Borne basse exclue, borne haute incluse
        foreach ([[0, 1, 3000], [1, 3, 5000], [3, 5, 8000], [5, 10, 12000]] as [$min, $max, $prix]) {
            Tarif::updateOrCreate(
                ['zone_id' => null, 'poids_min' => $min, 'poids_max' => $max],
                ['prix' => $prix, 'actif' => true]
            );
        }
    }
}