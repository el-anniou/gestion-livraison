<?php

namespace App\Models;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\Priorite;
use App\Enums\TypeLivraison;
use App\Models\Concerns\GenereReference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\IssueLivraison;
use App\Enums\EtatReglement;
use App\Enums\PaiementStatut;
use Illuminate\Database\Eloquent\Builder;

class Commande extends Model
{
    use HasFactory, GenereReference;

    const PREFIXE_REFERENCE = 'CMD';

    // montant, statut, reference et cree_par sont fixés par la logique métier, pas par un formulaire
    protected $fillable = [
        'client_id',
        'zone_id',
        'date_commande',
        'adresse_depart',
        'adresse_destination',
        'type_livraison',
        'priorite',
    ];

    protected static function booted(): void
    {
        static::creating(function (Commande $commande) {
            $commande->date_commande ??= now();
        });
    }

    protected function casts(): array
    {
        return [
            'date_commande' => 'datetime',
            'type_livraison' => TypeLivraison::class,
            'priorite' => Priorite::class,
            'montant' => 'integer',
            'statut' => CommandeStatut::class,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /** Auteur de la saisie : client, agent ou administrateur. */
    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    public function colis(): HasMany
    {
        return $this->hasMany(Colis::class);
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    /** Une commande n'est modifiable que tant qu'aucun colis n'a été pris en charge. */
    public function estModifiable(): bool
    {
        return in_array($this->statut, [CommandeStatut::EN_ATTENTE, CommandeStatut::CONFIRMEE], true);
    }

    /** Annulable tant qu'aucun colis n'a dépassé le statut PRIS_EN_CHARGE. */
    public function peutEtreAnnulee(): bool
    {
            // Montant figé : on annule d'abord le paiement
        if ($this->paiementActif() !== null) {
            return false;
        }
        
        $statutsAnnulables = [CommandeStatut::EN_ATTENTE, CommandeStatut::CONFIRMEE, CommandeStatut::EN_PREPARATION];

        if (! in_array($this->statut, $statutsAnnulables, true)) {
            return false;
        }

        $tolerés = [ColisStatut::CREE->value, ColisStatut::PRIS_EN_CHARGE->value, ColisStatut::ANNULE->value];

        return ! $this->colis()->whereNotIn('statut', $tolerés)->exists();
        
    }

        /** Vrai si ce livreur a livré au moins un colis de la commande (il peut alors l'encaisser). */
    public function aEteLivreePar(Livreur $livreur): bool
    {
        return Livraison::query()
            ->where('issue', IssueLivraison::SUCCES->value)
            ->whereIn('colis_id', $this->colis()->select('colis.id'))
            ->whereHas('tournee', fn ($q) => $q->where('livreur_id', $livreur->id))
            ->exists();
    }

        /** Le paiement non annulé de la commande, s'il existe (une commande n'en a qu'un). */
    public function paiementActif(): ?Paiement
    {
        $paiements = $this->relationLoaded('paiements') ? $this->paiements : $this->paiements()->get();

        return $paiements->first(fn (Paiement $p) => $p->statut !== PaiementStatut::ANNULE);
    }

    public function etatReglement(): EtatReglement
    {
        return match ($this->paiementActif()?->statut) {
            PaiementStatut::PAYE => EtatReglement::PAYEE,
            PaiementStatut::PARTIEL => EtatReglement::PARTIELLE,
            PaiementStatut::EN_ATTENTE => EtatReglement::EN_ATTENTE,
            default => EtatReglement::NON_PAYEE,
        };
    }
        /** Commandes en attente : l'agent doit enregistrer les colis puis confirmer. */
    public function scopeATraiter(Builder $requete): Builder
    {
        return $requete->where('statut', CommandeStatut::EN_ATTENTE->value);
    }

    /** Commandes confirmées dont au moins un colis n'est pas encore arrivé à l'agence. */
    public function scopeAReceptionner(Builder $requete): Builder
    {
        return $requete
            ->whereIn('statut', [CommandeStatut::CONFIRMEE->value, CommandeStatut::EN_PREPARATION->value])
            ->whereHas('colis', fn ($colis) => $colis->whereIn('statut', [
                ColisStatut::CREE->value,
                ColisStatut::PRIS_EN_CHARGE->value,
                ColisStatut::EN_TRANSIT->value,
            ]));
    }

    /** Commandes livrées sans aucun paiement non annulé. */
    public function scopeImpayees(Builder $requete): Builder
    {
        return $requete
            ->where('statut', CommandeStatut::LIVREE->value)
            ->where('montant', '>', 0)
            ->whereDoesntHave('paiements', fn ($paiements) => $paiements->where('statut', '!=', PaiementStatut::ANNULE->value));
    }
}