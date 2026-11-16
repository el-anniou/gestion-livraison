<?php

namespace App\Models;

use App\Enums\TourneeStatut;
use App\Models\Concerns\GenereReference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tournee extends Model
{
    use HasFactory, GenereReference;

    const PREFIXE_REFERENCE = 'TOU';

    protected $fillable = ['livreur_id', 'date_tournee', 'heure_depart', 'heure_fin'];

    protected function casts(): array
    {
        return [
            'date_tournee' => 'date',
            'statut' => TourneeStatut::class,
        ];
    }

    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class);
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    public function colis(): BelongsToMany
    {
        return $this->belongsToMany(Colis::class, 'tournee_details', 'tournee_id', 'colis_id')
            ->using(TourneeDetail::class)
            ->withPivot('id', 'ordre')
            ->withTimestamps();
    }

    public function livraisons(): HasMany
    {
        return $this->hasMany(Livraison::class);
    }

    /** Tournées actives : planifiées ou en cours (RM10 ne s'intéresse qu'à elles). */
    public function scopeActives(Builder $requete): Builder
    {
        return $requete->whereIn('statut', [TourneeStatut::PLANIFIEE->value, TourneeStatut::EN_COURS->value]);
    }

    /**
     * Tournées d'un livreur, le même jour, dont le créneau recouvre [debut, fin].
     * Deux créneaux qui se touchent (l'un finit à 12:00, l'autre commence à 12:00) ne se recouvrent pas.
     */
    public function scopeChevauchant(Builder $requete, int $livreurId, string $date, string $debut, string $fin): Builder
    {
        return $requete
            ->where('livreur_id', $livreurId)
            ->whereDate('date_tournee', $date)
            ->where('heure_depart', '<', $fin)
            ->where('heure_fin', '>', $debut);
    }
}