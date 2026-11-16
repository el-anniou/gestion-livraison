<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tarif extends Model
{
    use HasFactory;

    protected $fillable = ['zone_id', 'poids_min', 'poids_max', 'prix', 'actif'];

    protected function casts(): array
    {
        return [
            'poids_min' => 'decimal:2',
            'poids_max' => 'decimal:2',
            'prix' => 'integer',
            'actif' => 'boolean',
        ];
    }

    /** Peut être null : un tarif sans zone est un tarif général. */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}