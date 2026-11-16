<?php

namespace App\Http\Controllers;

use App\Enums\Priorite;
use App\Enums\StatutCompte;
use App\Enums\TypeLivraison;
use App\Models\Zone;
use App\Services\TarificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Simulateur de prix du tableau de bord : le même moteur que l'enregistrement d'une commande (RM08).
 * Ouvert à l'administrateur, aux agents et aux clients (le groupe de routes exclut les livreurs).
 */
class SimulationPrixController extends Controller
{
    public function __invoke(Request $request, TarificationService $tarification): JsonResponse
    {
        $donnees = $request->validate([
            'zone_id' => ['required', 'integer', Rule::exists('zones', 'id')->where('statut', StatutCompte::ACTIF->value)],
            'type_livraison' => ['required', Rule::enum(TypeLivraison::class)],
            'priorite' => ['required', Rule::enum(Priorite::class)],
            'poids' => ['required', 'array', 'min:1', 'max:20'],
            'poids.*' => ['required', 'numeric', 'gt:0', 'max:1000'],
        ]);

        $devis = $tarification->calculer(
            Zone::findOrFail($donnees['zone_id']),
            $donnees['poids'],
            TypeLivraison::from($donnees['type_livraison']),
            Priorite::from($donnees['priorite']),
        );

        return response()->json([
            'montant' => $devis->montant,
            'lignes' => $devis->lignes,
            'coefficient' => $devis->coefficient,
        ]);
    }
}