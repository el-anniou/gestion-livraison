<?php

namespace App\Enums\Concerns;

trait ProvidesOptions
{
    /** Liste « valeur => libellé », utile pour les menus déroulants React. */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /** Liste des valeurs seules. */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}