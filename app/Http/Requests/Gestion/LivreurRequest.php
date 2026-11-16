<?php

namespace App\Http\Requests\Gestion;

use App\Enums\StatutLivreur;
use App\Enums\TypeVehicule;
use Illuminate\Validation\Rule;

class LivreurRequest extends CompteRequest
{
    public function rules(): array
    {
        return [
            ...$this->reglesCompte($this->route('livreur')?->user_id),
            'type_vehicule' => ['required', Rule::enum(TypeVehicule::class)],
            'numero_vehicule' => ['required', 'string', 'max:30'],
            'statut' => ['required', Rule::enum(StatutLivreur::class)],
        ];
    }
}