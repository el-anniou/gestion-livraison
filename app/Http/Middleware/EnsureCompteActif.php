<?php

namespace App\Http\Middleware;

use App\Enums\StatutCompte;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** U9 : un compte désactivé est déconnecté dès sa prochaine requête, même si sa session était encore ouverte. */
class EnsureCompteActif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $statut = $user->statut instanceof \BackedEnum ? $user->statut->value : (string) $user->statut;

            if ($statut === StatutCompte::INACTIF->value) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['email' => 'Ce compte est désactivé. Contactez l\'administrateur.']);
            }
        }

        return $next($request);
    }
}