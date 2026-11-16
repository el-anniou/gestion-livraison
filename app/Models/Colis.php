<?php

namespace App\Models;

use App\Enums\ColisStatut;
use App\Models\Concerns\GenereReference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Colis extends Model
{
    use HasFactory, GenereReference;

    const PREFIXE_REFERENCE = 'COL';

    // « colis » est identique au singulier et au pluriel : on fixe le nom de table pour éviter toute ambiguïté
    protected $table = 'colis';

    protected $fillable = [
        'commande_id',
        'description',
        'poids',
        'longueur',
        'largeur',
        'hauteur',
        'valeur_declaree',
        'fragile',
    ];

    protected function casts(): array
    {
        return [
            'poids' => 'decimal:2',
            'longueur' => 'decimal:2',
            'largeur' => 'decimal:2',
            'hauteur' => 'decimal:2',
            'valeur_declaree' => 'integer',
            'fragile' => 'boolean',
            'statut' => ColisStatut::class,
        ];
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    /** Tournées auxquelles le colis est (ou a été) affecté, via la table tournee_details. */
    public function tournees(): BelongsToMany
    {
        return $this->belongsToMany(Tournee::class, 'tournee_details', 'colis_id', 'tournee_id')
            ->using(TourneeDetail::class)
            ->withPivot('id', 'ordre')
            ->withTimestamps();
    }

    public function historiques(): HasMany
    {
        return $this->hasMany(HistoriqueStatut::class, 'colis_id');
    }

    public function livraisons(): HasMany
    {
        return $this->hasMany(Livraison::class, 'colis_id');
    }
}