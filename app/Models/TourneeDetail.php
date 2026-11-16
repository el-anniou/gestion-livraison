<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Table pivot colis ↔ tournée. Elle a sa propre colonne id, d'où $incrementing.
 */
class TourneeDetail extends Pivot
{
    protected $table = 'tournee_details';

    public $incrementing = true;

    protected $fillable = ['tournee_id', 'colis_id', 'ordre'];
}