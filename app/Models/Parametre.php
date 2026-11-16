<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parametre extends Model
{
    protected $fillable = ['cle', 'valeur', 'description'];

    /** Lit la valeur d'un paramètre, ou la valeur par défaut s'il n'existe pas. */
    public static function valeur(string $cle, ?string $defaut = null): ?string
    {
        return static::where('cle', $cle)->value('valeur') ?? $defaut;
    }
}