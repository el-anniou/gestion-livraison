<?php

namespace App\Services;

use App\Enums\Priorite;
use App\Enums\StatutCompte;
use App\Enums\TypeLivraison;
use App\Models\Parametre;
use App\Models\Tarif;
use App\Models\Zone;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Les tarifs tels que les voit un client ou un agent : zones desservies, prix par poids, règles.
 * Les prix donnés en exemple sont calculés par le moteur (TarificationService) : ils ne peuvent pas diverger des commandes.
 */
class GrilleTarifaireService
{
    public function __construct(private TarificationService $tarification) {}

    public function donnees(): array
    {
        // De la zone la moins chère à la plus chère
        $zones = Zone::where('statut', StatutCompte::ACTIF->value)->orderBy('tarif_base')->orderBy('id')->get();

        $tranches = Tarif::where('actif', true)->orderBy('poids_min')->get();
        $generales = $tranches->whereNull('zone_id')->values();
        $parZone = $tranches->whereNotNull('zone_id')->groupBy('zone_id');

        $standard = TypeLivraison::from('STANDARD');
        $express = TypeLivraison::from('EXPRESS');

        $premiere = $zones->first();

        return [
            'zones' => $zones->map(fn (Zone $zone) => [
                'id' => $zone->id,
                'nom' => $zone->nom,
                'description' => $zone->description,
                'tarif_base' => (int) $zone->tarif_base,
                'tranches_propres' => $this->presenter($parZone->get($zone->id, collect())),
                'exemple_standard' => $this->montant($zone, [2], $standard),
                'exemple_express' => $this->montant($zone, [2], $express),
            ])->values()->all(),
            'tranches' => $this->presenter($generales),
            'regles' => [
                'coef_express' => (float) Parametre::valeur('coef_express', '1.50'),
                'coef_urgente' => (float) Parametre::valeur('coef_urgente', '1.25'),
                'supplement_par_kg' => (int) Parametre::valeur('supplement_par_kg', '1500'),
                'seuil_supplement' => $generales->isNotEmpty() ? (float) $generales->last()->poids_max : null,
                'delai_standard_heures' => (int) Parametre::valeur('delai_standard_heures', '72'),
                'delai_express_heures' => (int) Parametre::valeur('delai_express_heures', '24'),
            ],
            // Un exemple complet, calculé par le moteur : deux colis dans la zone la moins chère
            'exemple' => $premiere ? $this->exemple($premiere, [0.5, 2], $standard) : null,
            // « À partir de » : un petit colis de 0,5 kg dans la zone la moins chère, en livraison standard
            'a_partir_de' => $premiere ? $this->montant($premiere, [0.5], $standard) : null,
        ];
    }

    private function montant(Zone $zone, array $poids, TypeLivraison $type): ?int
    {
        try {
            return $this->tarification->calculer($zone, $poids, $type, Priorite::from('NORMALE'))->montant;
        } catch (ValidationException) {
            return null; // aucune tranche applicable : la page s'affiche quand même, sans exemple
        }
    }

    private function exemple(Zone $zone, array $poids, TypeLivraison $type): ?array
    {
        try {
            $devis = $this->tarification->calculer($zone, $poids, $type, Priorite::from('NORMALE'));
        } catch (ValidationException) {
            return null;
        }

        return ['zone' => $zone->nom, 'poids' => $poids, 'lignes' => $devis->lignes, 'montant' => $devis->montant];
    }

    /** @return array<int, array{min: float, max: float, prix: int}> */
    private function presenter(Collection $tranches): array
    {
        return $tranches
            ->map(fn (Tarif $t) => [
                'min' => (float) $t->poids_min,
                'max' => (float) $t->poids_max,
                'prix' => (int) $t->prix,
            ])
            ->values()
            ->all();
    }
}