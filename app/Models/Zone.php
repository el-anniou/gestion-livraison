<?php

namespace App\Models;

use App\Enums\StatutCompte;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zone extends Model
{
    use HasFactory;

    protected $fillable = ['nom', 'description', 'tarif_base', 'statut'];

    protected function casts(): array
    {
        return [
            'tarif_base' => 'integer',
            'statut' => StatutCompte::class,
        ];
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class);
    }

    public function tarifs(): HasMany
    {
        return $this->hasMany(Tarif::class);
    }
}