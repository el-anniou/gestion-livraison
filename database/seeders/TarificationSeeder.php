<?php

namespace Database\Seeders;

use App\Enums\StatutCompte;
use App\Models\Parametre;
use App\Models\Tarif;
use App\Models\Zone;
use Illuminate\Database\Seeder;

class TarificationSeeder extends Seeder
{
    public function run(): void
    {
        // Paramètres modifiables par l'administrateur (valeurs de démonstration)
        $parametres = [
            ['adresse_agence', 'Agence de livraison, Analakely, Antananarivo', "Adresse de l'agence : point de départ de toutes les livraisons"],

            ['coef_express', '1.50', 'Coefficient appliqué aux livraisons EXPRESS'],
            ['coef_urgente', '1.25', 'Coefficient appliqué aux commandes URGENTE'],
            ['supplement_par_kg', '1500', 'Supplément (Ar) par kilo entamé au-delà de la dernière tranche'],
            ['delai_standard_heures', '72', 'Délai de livraison STANDARD, au-delà duquel un colis est en retard'],
            ['delai_express_heures', '24', 'Délai de livraison EXPRESS, au-delà duquel un colis est en retard'],
        ];

        foreach ($parametres as [$cle, $valeur, $description]) {
            Parametre::updateOrCreate(['cle' => $cle], ['valeur' => $valeur, 'description' => $description]);
        }

        // Zones = les 6 arrondissements de la Commune Urbaine d'Antananarivo.
        // L'agence est au centre (1er arrondissement) : le tarif de base croît avec l'éloignement.
        // Prix de démonstration, modifiables par l'administrateur ; quartiers cités d'après le décret n°2015-592.
        $zones = [
            ['1er arrondissement', 2000, 'Centre-ville : Analakely, Isotry, Soarano, Ankasina, 67 ha, Isoraka, Andavamamba, Antohomadinika'],
            ['2e arrondissement', 3000, 'Ambanidia, Ambatoroka, Ambohipo, Antanimora, Mandroseza, Tsiadana'],
            ['3e arrondissement', 3000, 'Ankorondrano, Andravoahangy, Antanimena, Behoririka, Ampandrana, Tsaramasay'],
            ['4e arrondissement', 4000, 'Anosibe, Anosizato, Fiadanana, Ampefiloha, Mananjara, Mandrangobato, Soanierana'],
            ['5e arrondissement', 4000, 'Ivandry, Analamahitsy, Ambatobe, Ambohimirary, Anjanahary, Nanisana'],
            ['6e arrondissement', 5000, 'Ambodihady, Anosivavaka, Andranomena, Amorona, Ambohimiadana, Antanety'],
        ];

        foreach ($zones as [$nom, $tarifBase, $description]) {
            Zone::updateOrCreate(
                ['nom' => $nom],
                ['description' => $description, 'tarif_base' => $tarifBase, 'statut' => StatutCompte::ACTIF]
            );
        }

        // Tranches de poids générales (zone_id NULL) : borne basse exclue, borne haute incluse
        $tranches = [
            [0, 1, 3000],
            [1, 3, 5000],
            [3, 5, 8000],
            [5, 10, 12000],
        ];

        foreach ($tranches as [$min, $max, $prix]) {
            Tarif::updateOrCreate(
                ['zone_id' => null, 'poids_min' => $min, 'poids_max' => $max],
                ['prix' => $prix, 'actif' => true]
            );
        }
    }
}