<?php

namespace App\Services;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\Role;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Parametre;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommandeService
{
    private const CHAMPS_COMMANDE = ['zone_id', 'adresse_destination', 'type_livraison', 'priorite'];

    private const CHAMPS_COLIS = ['description', 'poids', 'longueur', 'largeur', 'hauteur', 'valeur_declaree', 'fragile'];

    public function __construct(
        private HistoriqueService $historique,
        private ChangementStatutService $statuts,
        private MontantCommandeService $montants,
    ) {}

    /** Crée la commande, ses colis éventuels et l'historique initial de chaque colis, en une seule transaction. */
    public function creer(User $auteur, array $donnees): Commande
    {
        return DB::transaction(function () use ($auteur, $donnees) {
            $commande = new Commande(Arr::only($donnees, self::CHAMPS_COMMANDE));

            // Point de prise en charge saisi par le personnel ; pour un client, c'est l'adresse de l'agence
            $commande->adresse_depart = $donnees['adresse_depart'] ?? Parametre::valeur('adresse_agence', 'Agence principale');

            // Un client commande toujours pour lui-même ; le personnel désigne le client
            $commande->client_id = $auteur->aLeRole(Role::CLIENT) ? $auteur->client->id : $donnees['client_id'];
            $commande->cree_par = $auteur->id;
            $commande->statut = CommandeStatut::EN_ATTENTE;
            $commande->montant = 0;
            $commande->save();

            // Une commande saisie par un client n'a pas encore de colis : l'agent les enregistrera
            foreach ($donnees['colis'] ?? [] as $ligne) {
                $this->creerColis($commande, $ligne, $auteur);
            }

            $this->montants->recalculer($commande);

            return $commande;
        });
    }

    public function modifier(Commande $commande, array $donnees): Commande
    {
        $this->exigerModifiable($commande);

        return DB::transaction(function () use ($commande, $donnees) {
            $commande->fill(Arr::only($donnees, self::CHAMPS_COMMANDE));

            if (isset($donnees['adresse_depart'])) {
                $commande->adresse_depart = $donnees['adresse_depart'];
            }

            $commande->save();
            $this->montants->recalculer($commande);

            return $commande;
        });
    }

    public function ajouterColis(Commande $commande, array $ligne, User $auteur): Colis
    {
        $this->exigerModifiable($commande);

        return DB::transaction(function () use ($commande, $ligne, $auteur) {
            $colis = $this->creerColis($commande, $ligne, $auteur);
            $this->montants->recalculer($commande);

            return $colis;
        });
    }

    public function modifierColis(Colis $colis, array $ligne): Colis
    {
        $commande = $colis->commande;
        $this->exigerModifiable($commande);

        if ($colis->statut !== ColisStatut::CREE) {
            throw ValidationException::withMessages(['commande' => 'Ce colis a déjà été pris en charge : il ne peut plus être modifié.']);
        }

        return DB::transaction(function () use ($colis, $ligne, $commande) {
            $colis->update(Arr::only($ligne, self::CHAMPS_COLIS));
            $this->montants->recalculer($commande);

            return $colis;
        });
    }

    public function confirmer(Commande $commande): Commande
    {
        if ($commande->statut !== CommandeStatut::EN_ATTENTE) {
            throw ValidationException::withMessages(['commande' => 'Seule une commande en attente peut être confirmée.']);
        }

        if (! $commande->colis()->where('statut', '!=', ColisStatut::ANNULE->value)->exists()) {
            throw ValidationException::withMessages(['commande' => 'Ajoutez au moins un colis avant de confirmer la commande.']);
        }

        $commande->statut = CommandeStatut::CONFIRMEE;
        $commande->save();

        return $commande;
    }

    /** Annule la commande et tous ses colis, avec leur historique. */
    public function annuler(Commande $commande, User $auteur): Commande
    {
        if (! $commande->peutEtreAnnulee()) {
            throw ValidationException::withMessages(['commande' => 'Cette commande ne peut plus être annulée : un colis est en transit ou en livraison, ou un paiement est enregistré (annulez-le d\'abord).']);
        }

        return DB::transaction(function () use ($commande, $auteur) {
            $aAnnuler = $commande->colis()->where('statut', '!=', ColisStatut::ANNULE->value)->get();

            foreach ($aAnnuler as $colis) {
                // Le montant de la commande annulée reste celui d'origine : pas de recalcul colis par colis
                $this->statuts->changer($colis, ColisStatut::ANNULE, $auteur, recalculerMontant: false);
            }

            $commande->statut = CommandeStatut::ANNULEE;
            $commande->save();

            return $commande;
        });
    }

    private function creerColis(Commande $commande, array $ligne, User $auteur): Colis
    {
        $colis = new Colis(Arr::only($ligne, self::CHAMPS_COLIS));
        $colis->commande_id = $commande->id;
        $colis->statut = ColisStatut::CREE;
        $colis->save();

        $this->historique->enregistrer($colis, null, ColisStatut::CREE, $auteur);

        return $colis;
    }

    private function exigerModifiable(Commande $commande): void
    {
        if (! $commande->estModifiable()) {
            throw ValidationException::withMessages(['commande' => 'Cette commande ne peut plus être modifiée : elle est déjà en cours de traitement.']);
        }
    }
}