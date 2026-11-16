<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ReferenceGenerator
{
    /**
     * Retourne la prochaine référence d'un préfixe, par exemple COL-2026-00001.
     * Le compteur repart à 1 chaque année.
     */
    public function suivante(string $prefixe): string
    {
        $annee = (int) now()->format('Y');

        $valeur = DB::transaction(function () use ($prefixe, $annee) {
            // Crée la ligne du compteur si elle n'existe pas encore (sans erreur en cas de doublon)
            DB::table('sequences')->insertOrIgnore([
                'prefixe' => $prefixe,
                'annee' => $annee,
                'derniere_valeur' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Verrou : deux requêtes simultanées ne peuvent pas lire la même valeur
            $sequence = DB::table('sequences')
                ->where('prefixe', $prefixe)
                ->where('annee', $annee)
                ->lockForUpdate()
                ->first();

            $suivante = $sequence->derniere_valeur + 1;

            DB::table('sequences')
                ->where('id', $sequence->id)
                ->update(['derniere_valeur' => $suivante, 'updated_at' => now()]);

            return $suivante;
        });

        return sprintf('%s-%d-%05d', $prefixe, $annee, $valeur);
    }
}