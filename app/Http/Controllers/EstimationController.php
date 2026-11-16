<?php

namespace App\Http\Controllers;

use App\Enums\Priorite;
use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Enums\TypeLivraison;
use App\Models\Zone;
use App\Services\TarificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Estimation du prix en direct pour le formulaire du personnel : le même moteur que l'enregistrement (RM08). */
class EstimationController extends Controller
{
    public function __invoke(Request $request, TarificationService $tarification): JsonResponse
    {
        abort_unless($request->user()->aLeRole(Role::ADMINISTRATEUR, Role::AGENT), 403);

        $donnees = $request->validate([
            'zone_id' => ['required', 'integer', Rule::exists('zones', 'id')->where('statut', StatutCompte::ACTIF->value)],
            'type_livraison' => ['required', Rule::enum(TypeLivraison::class)],
            'priorite' => ['required', Rule::enum(Priorite::class)],
            'poids' => ['required', 'array', 'min:1', 'max:50'],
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