<?php

namespace App\Http\Controllers;

use App\Http\Requests\InscriptionRequest;
use App\Services\InscriptionClientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class InscriptionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Inscription');
    }

    public function store(InscriptionRequest $request, InscriptionClientService $inscription): RedirectResponse
    {
        $user = $inscription->inscrire($request->validated());

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Bienvenue ' . $user->prenom . ' ! Votre compte est créé.');
    }
}