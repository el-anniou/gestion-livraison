<?php

namespace App\Models;

use App\Enums\ColisStatut;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoriqueStatut extends Model
{
    // Une ligne d'historique n'est jamais modifiée : pas de updated_at
    const UPDATED_AT = null;

    protected $fillable = ['colis_id', 'user_id', 'ancien_statut', 'nouveau_statut'];

    protected function casts(): array
    {
        return [
            'ancien_statut' => ColisStatut::class,
            'nouveau_statut' => ColisStatut::class,
        ];
    }

    public function colis(): BelongsTo
    {
        return $this->belongsTo(Colis::class);
    }

    /** Utilisateur ayant effectué le changement de statut (RM06). */
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}