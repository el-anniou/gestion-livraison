<?php

namespace App\Services;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Models\Colis;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Enums\PaiementStatut;

/**
 * Point unique de modification du statut d'un colis.
 * RM05 : la matrice de ColisStatut interdit les transitions incohérentes (LIVRE est terminal).
 * RM06 : chaque changement est enregistré dans l'historique.
 */
class ChangementStatutService
{
    public function __construct(
        private HistoriqueService $historique,
        private CommandeStatutService $statutsCommande,
        private MontantCommandeService $montants,
    ) {}

    public function changer(Colis $colis, ColisStatut $nouveau, User $auteur, bool $recalculerMontant = true): Colis
    {
        return DB::transaction(function () use ($colis, $nouveau, $auteur, $recalculerMontant) {
            // Verrou : on relit le statut réel, pour que deux actions simultanées ne s'écrasent pas
            $colis = Colis::whereKey($colis->id)->lockForUpdate()->firstOrFail();
            $ancien = $colis->statut;

            if (! $ancien->peutPasserA($nouveau)) {
                throw ValidationException::withMessages([
                    'colis' => "{$colis->reference} : le passage de « {$ancien->label()} » à « {$nouveau->label()} » est interdit.",
                ]);
            }

            $colis->statut = $nouveau;
            $colis->save();

            $this->historique->enregistrer($colis, $ancien, $nouveau, $auteur);

            $commande = $this->statutsCommande->recalculer($colis->commande);

            // Un colis annulé change le prix, sauf si toute la commande est annulée
            if ($nouveau === ColisStatut::ANNULE && $recalculerMontant && $commande->statut !== CommandeStatut::ANNULEE) {
                $this->montants->recalculer($commande);
            }

            return $colis;
        });
    }

    /** Prochaine étape d'agence, ou null si le personnel ne peut pas faire avancer ce colis. */
    public function etapeSuivante(Colis $colis): ?ColisStatut
    {
        $suivante = $colis->statut->etapeAgenceSuivante();

        // La commande doit être confirmée : on ne manipule pas les colis d'une commande en attente ou annulée
        return $suivante !== null && $colis->commande->statut->permetAffectation() ? $suivante : null;
    }

    public function avancer(Colis $colis, User $auteur): Colis
    {
        $suivante = $this->etapeSuivante($colis);

        if ($suivante === null) {
            throw ValidationException::withMessages([
                'colis' => "{$colis->reference} ne peut pas avancer : la commande doit être confirmée et le colis encore à l'agence.",
            ]);
        }

        return $this->changer($colis, $suivante, $auteur);
    }

    public function peutEtreAnnule(Colis $colis): bool
    {
        return ! in_array($colis->commande->statut, [CommandeStatut::ANNULEE, CommandeStatut::LIVREE], true)
            && $colis->statut->peutPasserA(ColisStatut::ANNULE)
            && ! $colis->tournees()->actives()->exists()
            // Montant figé : un colis ne s'annule pas tant que la commande est payée
            && ! $colis->commande->paiements()->where('statut', '!=', PaiementStatut::ANNULE->value)->exists();
    }

    public function annuler(Colis $colis, User $auteur): Colis
    {
        if (! $this->peutEtreAnnule($colis)) {
            throw ValidationException::withMessages([
                'colis' => "{$colis->reference} ne peut pas être annulé : il est livré, en cours de livraison, dans une tournée active (retirez-le d'abord), ou la commande a un paiement (annulez-le d'abord).",
            ]);
        }

        return $this->changer($colis, ColisStatut::ANNULE, $auteur);
    }
}