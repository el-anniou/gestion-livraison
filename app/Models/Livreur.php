<?php

namespace App\Models;

use App\Enums\StatutLivreur;
use App\Enums\TourneeStatut;
use App\Enums\TypeVehicule;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Livreur extends Model
{
    use HasFactory;

    protected $fillable = ['type_vehicule', 'numero_vehicule', 'statut', 'date_inscription'];

    protected function casts(): array
    {
        return [
            'type_vehicule' => TypeVehicule::class,
            'statut' => StatutLivreur::class,
            'date_inscription' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tournees(): HasMany
    {
        return $this->hasMany(Tournee::class);
    }

    /** Vrai si le livreur a une tournée planifiée ou en cours. */
    public function aUneTourneeActive(): bool
    {
        return $this->tournees()
            ->whereIn('statut', [TourneeStatut::PLANIFIEE->value, TourneeStatut::EN_COURS->value])
            ->exists();
    }
}