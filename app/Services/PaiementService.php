<?php

namespace App\Services;

use App\Enums\ModePaiement;
use App\Enums\PaiementStatut;
use App\Enums\Role;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * RM07 : le montant payé ne dépasse jamais le montant de la commande.
 * Règle retenue : un seul paiement non annulé par commande, d'un montant exactement égal au sien.
 */
class PaiementService
{
    public function __construct(private CommandeStatutService $commandes) {}

    public function enregistrer(User $auteur, Commande $commande, array $donnees): Paiement
    {
        return DB::transaction(function () use ($auteur, $commande, $donnees) {
            // Verrou : deux enregistrements simultanés sur la même commande passent l'un après l'autre
            $commande = Commande::whereKey($commande->id)->lockForUpdate()->firstOrFail();

            if (! $commande->statut->permetEncaissement()) {
                $this->refuser('commande', 'Le paiement s\'enregistre une fois les colis pris en charge par l\'agence.');
            }

            // Aucun colis n'a pu être livré : on n'encaisse pas une livraison qui n'a pas abouti
            if ($this->commandes->tousColisEnEchec($commande)) {
                $this->refuser('commande', 'Tous les colis de cette commande sont en échec de livraison : aucun paiement n\'est possible tant qu\'ils n\'ont pas été livrés.');
            }

            if ($commande->montant <= 0) {
                $this->refuser('commande', 'Cette commande n\'a aucun montant à encaisser.');
            }

            // Le client a pu payer à l'agence avant la livraison : le livreur n'a alors rien à encaisser
            if ($commande->paiements()->where('statut', '!=', PaiementStatut::ANNULE->value)->exists()) {
                $this->refuser('commande', 'Cette commande a déjà un paiement : rien à encaisser.');
            }

            $montant = (int) $donnees['montant'];
            $du = $this->ar($commande->montant);

            // RM07
            if ($montant > $commande->montant) {
                $this->refuser('montant', "Le montant saisi dépasse le montant de la commande ({$du}) : un paiement ne peut jamais dépasser le total de la commande.");
            }

            if ($montant < $commande->montant) {
                $this->refuser('montant', "Le montant saisi est inférieur au montant de la commande ({$du}) : le paiement partiel n'est pas géré.");
            }

            $mode = ModePaiement::from($donnees['mode_paiement']);

            // Seul le personnel peut annoncer un paiement à vérifier ; le livreur encaisse toujours sur le moment
            $aVerifier = (bool) ($donnees['a_verifier'] ?? false) && $auteur->aLeRole(Role::ADMINISTRATEUR, Role::AGENT);

            if ($aVerifier && ! $mode->peutEtreAVerifier()) {
                $this->refuser('a_verifier', 'Seul un paiement par mobile money ou par carte peut être mis en attente de vérification.');
            }

            $paiement = new Paiement(['montant' => $montant, 'mode_paiement' => $mode]);
            $paiement->commande_id = $commande->id;
            $paiement->saisi_par = $auteur->id;
            $paiement->date_paiement = now();   // heure du serveur
            $paiement->statut = $aVerifier ? PaiementStatut::EN_ATTENTE : PaiementStatut::PAYE;
            $paiement->save();

            return $paiement;
        });
    }

    /** Un paiement annoncé (EN_ATTENTE) est vérifié par le personnel : il devient PAYE. */
    public function valider(Paiement $paiement): Paiement
    {
        return DB::transaction(function () use ($paiement) {
            $paiement = Paiement::whereKey($paiement->id)->lockForUpdate()->firstOrFail();

            if ($paiement->statut !== PaiementStatut::EN_ATTENTE) {
                $this->refuser('paiement', "Seul un paiement en attente peut être validé ({$paiement->reference} est « {$paiement->statut->label()} »).");
            }

            $paiement->statut = PaiementStatut::PAYE;
            $paiement->save();

            return $paiement;
        });
    }

    /** Annule un paiement saisi par erreur. Ce n'est pas un remboursement : aucun mouvement d'argent n'est géré. */
    public function annuler(Paiement $paiement, User $auteur, string $motif): Paiement
    {
        return DB::transaction(function () use ($paiement, $auteur, $motif) {
            $paiement = Paiement::whereKey($paiement->id)->lockForUpdate()->firstOrFail();

            if (! $paiement->statut->peutPasserA(PaiementStatut::ANNULE)) {
                $this->refuser('paiement', "Le paiement {$paiement->reference} est déjà annulé.");
            }

            $paiement->statut = PaiementStatut::ANNULE;
            $paiement->annule_par = $auteur->id;
            $paiement->annule_le = now();
            $paiement->motif_annulation = $motif;
            $paiement->save();

            return $paiement;
        });
    }

    private function ar(int $montant): string
    {
        return number_format($montant, 0, ',', ' ') . ' Ar';
    }

    private function refuser(string $champ, string $message): never
    {
        throw ValidationException::withMessages([$champ => $message]);
    }
}