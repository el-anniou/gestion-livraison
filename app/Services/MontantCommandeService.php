<?php

namespace App\Services;

use App\Enums\ColisStatut;
use App\Enums\PaiementStatut;
use App\Models\Commande;
use App\Models\Zone;

class MontantCommandeService
{
    public function __construct(private TarificationService $tarification) {}

    /** Recalcule le montant, sauf s'il a déjà été encaissé : un montant payé ne change plus. */
    public function recalculer(Commande $commande): void
    {
        // Dès qu'un paiement non annulé existe, le montant est figé
        if ($commande->paiements()->where('statut', '!=', PaiementStatut::ANNULE->value)->exists()) {
            return;
        }

        $commande->montant = $this->devis($commande)->montant;
        $commande->save();
    }

    /** Le calcul détaillé (RM08) d'après la zone, le type de livraison, la priorité et les colis non annulés. */
    public function devis(Commande $commande): DevisTarif
    {
        $poids = $commande->colis()
            ->where('statut', '!=', ColisStatut::ANNULE->value)
            ->orderBy('id')
            ->pluck('poids')
            ->map(fn ($valeur) => (float) $valeur)
            ->all();

        return $this->tarification->calculer(
            Zone::findOrFail($commande->zone_id),
            $poids,
            $commande->type_livraison,
            $commande->priorite,
        );
    }
}