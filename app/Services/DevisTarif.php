<?php

namespace App\Services;

/** Résultat d'un calcul de prix : le montant et son détail, ligne par ligne (la somme des lignes égale le montant). */
final readonly class DevisTarif
{
    /** @param  array<int, array{libelle: string, montant: int}>  $lignes */
    public function __construct(
        public int $montant,
        public array $lignes,
        public float $coefficient = 1.0,
    ) {}
}