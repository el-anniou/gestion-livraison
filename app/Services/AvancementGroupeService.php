<?php

namespace App\Services;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * « Tout passer à : … » : fait avancer d'une étape, ensemble, les colis les moins avancés d'une commande.
 * Le changement de chaque colis passe par ChangementStatutService::avancer() : mêmes règles, même historique.
 */
class AvancementGroupeService
{
    /** Circuit d'agence, dans l'ordre : le rang d'un colis est sa position dans cette liste. */
    private const CIRCUIT = [
        ColisStatut::CREE,
        ColisStatut::PRIS_EN_CHARGE,
        ColisStatut::EN_TRANSIT,
        ColisStatut::ARRIVE_AGENCE,
    ];

    /** Une commande en attente, annulée ou livrée n'a rien à faire avancer. */
    private const COMMANDES_CONCERNEES = [
        CommandeStatut::CONFIRMEE,
        CommandeStatut::EN_PREPARATION,
        CommandeStatut::EN_LIVRAISON,
    ];

    public function __construct(private ChangementStatutService $statuts) {}

    /** Étape que le clic fait atteindre, ou null s'il n'y a rien à faire avancer. Les colis de la commande doivent être chargés. */
    public function cible(Commande $commande): ?ColisStatut
    {
        if (! in_array($commande->statut, self::COMMANDES_CONCERNEES, true)) {
            return null;
        }

        // Seuls les colis du circuit d'agence comptent : les annulés, en livraison, en échec ou livrés sont ignorés
        $rangs = $commande->colis
            ->map(fn (Colis $colis) => $this->rang($colis))
            ->filter(fn ($rang) => $rang !== null);

        // Aucun colis dans le circuit, ou tous déjà à l'agence (dernier rang)
        if ($rangs->isEmpty() || $rangs->min() >= count(self::CIRCUIT) - 1) {
            return null;
        }

        return self::CIRCUIT[$rangs->min() + 1];
    }

    /** Fait avancer d'une étape les colis les moins avancés. Retourne leur nombre. */
    public function avancer(Commande $commande, User $auteur): int
    {
        return DB::transaction(function () use ($commande, $auteur) {
            // On relit l'état réel sous verrou avant de décider
            $commande = Commande::whereKey($commande->id)->lockForUpdate()->firstOrFail();
            $commande->setRelation('colis', Colis::where('commande_id', $commande->id)->orderBy('id')->lockForUpdate()->get());

            $cible = $this->cible($commande);

            if ($cible === null) {
                throw ValidationException::withMessages([
                    'commande' => 'Aucun colis à faire avancer : la commande doit être confirmée, et ses colis ne doivent pas être déjà tous à l\'agence.',
                ]);
            }

            $rangCible = array_search($cible, self::CIRCUIT, true);

            // Les colis déjà plus avancés ne bougent pas : un clic après l'autre, tous se retrouvent à l'agence
            $enRetard = $commande->colis->filter(fn (Colis $colis) => $this->rang($colis) === $rangCible - 1);

            foreach ($enRetard as $colis) {
                $this->statuts->avancer($colis, $auteur);
            }

            return $enRetard->count();
        });
    }

    private function rang(Colis $colis): ?int
    {
        $rang = array_search($colis->statut, self::CIRCUIT, true);

        return $rang === false ? null : $rang;
    }
}