<?php

namespace App\Services;

use App\Enums\ColisStatut;
use App\Models\Colis;
use App\Models\HistoriqueStatut;
use App\Models\User;

/** RM06 : toute évolution d'un colis est enregistrée ici, et nulle part ailleurs. */
class HistoriqueService
{
    public function enregistrer(Colis $colis, ?ColisStatut $ancien, ColisStatut $nouveau, User $auteur): HistoriqueStatut
    {
        return HistoriqueStatut::create([
            'colis_id' => $colis->id,
            'user_id' => $auteur->id,
            'ancien_statut' => $ancien,   // null à la création du colis
            'nouveau_statut' => $nouveau,
        ]);
    }
}