<?php

namespace App\Models;

use App\Enums\IssueLivraison;
use App\Enums\MotifEchec;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Livraison extends Model
{
    use HasFactory;

    protected $fillable = [
        'colis_id',
        'tournee_id',
        'issue',
        'date_heure',
        'nom_receptionnaire',
        'commentaire',
        'signature_path',
        'photo_path',
        'latitude',
        'longitude',
        'motif_echec',
    ];

    protected function casts(): array
    {
        return [
            'issue' => IssueLivraison::class,
            'motif_echec' => MotifEchec::class,
            'date_heure' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function colis(): BelongsTo
    {
        return $this->belongsTo(Colis::class);
    }

    public function tournee(): BelongsTo
    {
        return $this->belongsTo(Tournee::class);
    }
}