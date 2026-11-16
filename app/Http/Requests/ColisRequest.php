<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ColisRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Création : la route porte {commande}. Modification : elle porte {colis}.
        return $this->route('colis')
            ? $this->user()->can('update', $this->route('colis'))
            : $this->user()->can('update', $this->route('commande'));
    }

    public function rules(): array
    {
        return self::regles();
    }

    /** Règles d'une ligne de colis, réutilisées par CommandeRequest avec le préfixe « colis.*. ». */
    public static function regles(string $prefixe = ''): array
    {
        return [
            $prefixe . 'description' => ['required', 'string', 'max:255'],
            $prefixe . 'poids' => ['required', 'numeric', 'gt:0', 'max:500'],
            $prefixe . 'longueur' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
            $prefixe . 'largeur' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
            $prefixe . 'hauteur' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
            $prefixe . 'valeur_declaree' => ['required', 'integer', 'min:0', 'max:1000000000'],
            $prefixe . 'fragile' => ['required', 'boolean'],
        ];
    }
}