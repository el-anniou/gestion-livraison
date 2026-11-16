<?php

namespace App\Models;

use App\Enums\StatutCompte;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Client extends Model
{
    use HasFactory;

    protected $fillable = ['adresse', 'statut'];

    protected function casts(): array
    {
        return ['statut' => StatutCompte::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class);
    }

    /** Tous les colis du client, en passant par ses commandes. */
    public function colis(): HasManyThrough
    {
        return $this->hasManyThrough(Colis::class, Commande::class);
    }
}