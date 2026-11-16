<?php

namespace App\Http\Controllers;

use App\Services\GrilleTarifaireService;
use Inertia\Inertia;
use Inertia\Response;

/** Consultation des tarifs par les agents : la même grille que celle du tableau de bord client. */
class GrilleTarifaireController extends Controller
{
    public function __invoke(GrilleTarifaireService $grille): Response
    {
        return Inertia::render('Grille/Index', $grille->donnees());
    }
}