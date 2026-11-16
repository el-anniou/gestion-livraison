<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ParametreRequest;
use App\Models\Parametre;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ParametreController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/Parametres/Edit', [
            'parametres' => Parametre::orderBy('id')->get(['cle', 'valeur', 'description']),
        ]);
    }

    public function update(ParametreRequest $request): RedirectResponse
    {
        foreach ($request->validated('valeurs') as $cle => $valeur) {
            Parametre::where('cle', $cle)->update(['valeur' => (string) $valeur]);
        }

        return back()->with('success', 'Paramètres enregistrés.');
    }
}