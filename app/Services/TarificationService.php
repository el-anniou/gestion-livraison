<?php

namespace App\Services;

use App\Enums\Priorite;
use App\Enums\TypeLivraison;
use App\Models\Parametre;
use App\Models\Tarif;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Moteur de calcul du prix d'une commande (RM08). Toute évolution des règles de prix se fait ici et nulle part ailleurs.
 *
 *   sous-total = tarif de base de la zone (une fois)
 *              + pour chaque colis : prix de sa tranche de poids (+ supplément au-delà de la dernière tranche)
 *   total      = sous-total × coefficient (EXPRESS ou URGENTE : le plus élevé des deux)
 */
class TarificationService
{
    /**
     * @param  array<int, float|int|string>  $poidsColis  poids de chaque colis, en kg
     */
    public function calculer(Zone $zone, array $poidsColis, TypeLivraison $type, Priorite $priorite): DevisTarif
    {
        if ($poidsColis === []) {
            return new DevisTarif(0, []);
        }

        $tranches = $this->tranchesApplicables($zone);

        if ($tranches->isEmpty()) {
            $this->refuser('poids', 'Aucune tranche de poids active n\'est définie : contactez l\'administrateur.');
        }

        $derniere = $tranches->last();
        $plafond = (float) $derniere->poids_max;
        $supplementParKg = (int) Parametre::valeur('supplement_par_kg', '1500');

        $base = (int) $zone->tarif_base;
        $lignes = [['libelle' => 'Tarif de base, ' . $zone->nom, 'montant' => $base]];
        $sousTotal = $base;

        foreach (array_values($poidsColis) as $i => $valeur) {
            $poids = (float) $valeur;
            $numero = $i + 1;

            if ($poids <= 0) {
                $this->refuser('poids', "Le poids du colis {$numero} doit être supérieur à 0 kg.");
            }

            // Au-delà de la dernière tranche, on applique son prix puis le supplément
            $tranche = $poids > $plafond
                ? $derniere
                : $tranches->first(fn (Tarif $t) => $poids > (float) $t->poids_min && $poids <= (float) $t->poids_max);

            if ($tranche === null) {
                $this->refuser('poids', 'Aucune tranche de tarif ne correspond à ' . $this->kg($poids) . '.');
            }

            $lignes[] = [
                'libelle' => "Colis {$numero} ({$this->kg($poids)}), tranche de {$this->nombre($tranche->poids_min)} à {$this->nombre($tranche->poids_max)} kg",
                'montant' => (int) $tranche->prix,
            ];
            $sousTotal += (int) $tranche->prix;

            if ($poids > $plafond) {
                // Kilo entamé = kilo dû ; round() évite les artefacts des nombres décimaux (10,2 - 10 = 0,19999...)
                $kilos = (int) ceil(round($poids - $plafond, 3));
                $supplement = $kilos * $supplementParKg;

                $lignes[] = ['libelle' => "Colis {$numero}, supplément : {$kilos} kg au-delà de {$this->nombre($plafond)} kg", 'montant' => $supplement];
                $sousTotal += $supplement;
            }
        }

        [$coefficient, $motif] = $this->coefficient($type, $priorite);
        $total = (int) round($sousTotal * $coefficient);

        if ($motif !== null) {
            $lignes[] = ['libelle' => 'Coefficient ' . number_format($coefficient, 2, ',', '') . " ({$motif})", 'montant' => $total - $sousTotal];
        }

        return new DevisTarif($total, $lignes, $coefficient);
    }

    /** Les tranches propres à la zone si elle en a d'actives, sinon les tranches générales. Triées par poids croissant. */
    private function tranchesApplicables(Zone $zone): Collection
    {
        $propres = Tarif::query()->where('actif', true)->where('zone_id', $zone->id)->orderBy('poids_min')->get();

        if ($propres->isNotEmpty()) {
            return $propres;
        }

        return Tarif::query()->where('actif', true)->whereNull('zone_id')->orderBy('poids_min')->get();
    }

    /** EXPRESS ou URGENTE : le plus élevé des deux, sans multiplication. @return array{0: float, 1: ?string} */
    private function coefficient(TypeLivraison $type, Priorite $priorite): array
    {
        $express = $type->value === 'EXPRESS' ? (float) Parametre::valeur('coef_express', '1.50') : 1.0;
        $urgente = $priorite->value === 'URGENTE' ? (float) Parametre::valeur('coef_urgente', '1.25') : 1.0;

        $coefficient = max($express, $urgente);

        if ($coefficient === 1.0) {
            return [1.0, null];
        }

        return [$coefficient, $express >= $urgente ? 'livraison express' : 'priorité urgente'];
    }

    private function kg(float $poids): string
    {
        return $this->nombre($poids) . ' kg';
    }

    /** 2.0 devient « 2 » ; 2.5 devient « 2,5 » ; 0.80 devient « 0,8 ». */
    private function nombre(float|string $valeur): string
    {
        return rtrim(rtrim(number_format((float) $valeur, 2, ',', ''), '0'), ',');
    }

    private function refuser(string $champ, string $message): never
    {
        throw ValidationException::withMessages([$champ => $message]);
    }
}