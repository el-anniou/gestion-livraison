<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class ParametreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->aLeRole(Role::ADMINISTRATEUR) ?? false;
    }

    public function rules(): array
    {
        return [
            'valeurs' => ['required', 'array'],
            // Adresse de départ de toutes les commandes (la colonne des paramètres accepte 100 caractères)
            'valeurs.adresse_agence' => ['required', 'string', 'max:100'],
            'valeurs.coef_express' => ['required', 'numeric', 'min:1', 'max:10'],
            'valeurs.coef_urgente' => ['required', 'numeric', 'min:1', 'max:10'],
            'valeurs.supplement_par_kg' => ['required', 'integer', 'min:0', 'max:1000000'],
            'valeurs.delai_standard_heures' => ['required', 'integer', 'min:1', 'max:720'],
            // Une livraison express ne peut pas avoir un délai plus long qu'une livraison standard
            'valeurs.delai_express_heures' => ['required', 'integer', 'min:1', 'lte:valeurs.delai_standard_heures'],
        ];
    }

    public function messages(): array
    {
        return [
            'valeurs.delai_express_heures.lte' => 'Le délai express ne peut pas dépasser le délai standard.',
        ];
    }
}