<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Enums\StatutCompte;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Double protection : la route est déjà limitée à l'administrateur
        return $this->user()?->aLeRole(Role::ADMINISTRATEUR) ?? false;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:100', Rule::unique('zones', 'nom')->ignore($this->route('zone'))],
            'description' => ['nullable', 'string', 'max:1000'],
            'tarif_base' => ['required', 'integer', 'min:0', 'max:10000000'],
            'statut' => ['required', Rule::enum(StatutCompte::class)],
        ];
    }

    public function attributes(): array
    {
        return ['nom' => 'nom', 'tarif_base' => 'tarif de base'];
    }
}