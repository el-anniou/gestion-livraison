<?php

namespace App\Http\Controllers;

use App\Services\GrilleTarifaireService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Page d'accueil publique : l'objectif de l'application et ce qu'elle propose. Un utilisateur connecté va à son tableau de bord. */
class AccueilController extends Controller
{
    public function __invoke(Request $request, GrilleTarifaireService $grille): Response|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        $donnees = $grille->donnees();

        return Inertia::render('Accueil', [
            // Des chiffres réels : le nombre de zones desservies, le prix d'entrée et les délais
            'apercu' => [
                'zones' => count($donnees['zones']),
                'a_partir_de' => $donnees['a_partir_de'],
                'delai_standard_heures' => $donnees['regles']['delai_standard_heures'],
                'delai_express_heures' => $donnees['regles']['delai_express_heures'],
            ],
        ]);
    }
}