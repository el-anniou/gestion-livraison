<?php

namespace App\Services;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Models\Commande;

/**
 * Le statut d'une commande est dérivé de ses colis. Il n'est jamais modifié à la main,
 * sauf la confirmation (EN_ATTENTE vers CONFIRMEE) et l'annulation de la commande entière.
 */
class CommandeStatutService
{
    public function recalculer(Commande $commande): Commande
    {
        if ($commande->statut === CommandeStatut::ANNULEE) {
            return $commande;
        }

        $tous = $commande->colis()->get()->pluck('statut');
        $actifs = $tous->reject(fn (ColisStatut $statut) => $statut === ColisStatut::ANNULE);

        $nouveau = match (true) {
            // Tous les colis annulés : la commande l'est aussi
            $tous->isNotEmpty() && $actifs->isEmpty() => CommandeStatut::ANNULEE,

            // En attente de confirmation : seule la confirmation manuelle la fait évoluer
            $commande->statut === CommandeStatut::EN_ATTENTE => CommandeStatut::EN_ATTENTE,

            $actifs->isNotEmpty() && $actifs->every(fn (ColisStatut $s) => $s === ColisStatut::LIVRE) => CommandeStatut::LIVREE,

            // Un colis en échec de livraison : la commande n'est jamais « en livraison ».
            // Elle attend une nouvelle affectation, donc elle repasse en préparation.
            $actifs->contains(fn (ColisStatut $s) => $s === ColisStatut::ECHEC_LIVRAISON) => CommandeStatut::EN_PREPARATION,

            // La livraison a commencé (une livraison partielle compte)
            $actifs->contains(fn (ColisStatut $s) => in_array($s, [ColisStatut::EN_LIVRAISON, ColisStatut::LIVRE], true)) => CommandeStatut::EN_LIVRAISON,

            $actifs->contains(fn (ColisStatut $s) => in_array(
                $s, [ColisStatut::PRIS_EN_CHARGE, ColisStatut::EN_TRANSIT, ColisStatut::ARRIVE_AGENCE], true
            )) => CommandeStatut::EN_PREPARATION,

            default => $commande->statut,
        };

        if ($nouveau !== $commande->statut) {
            $commande->statut = $nouveau;
            $commande->save();
        }

        return $commande;
    }

    /** Tous les colis non annulés de la commande sont en échec de livraison : aucun paiement n'est possible. */
    public function tousColisEnEchec(Commande $commande): bool
    {
        $total = $commande->colis()->where('statut', '!=', ColisStatut::ANNULE->value)->count();

        if ($total === 0) {
            return false;
        }

        return $commande->colis()->where('statut', ColisStatut::ECHEC_LIVRAISON->value)->count() === $total;
    }
}