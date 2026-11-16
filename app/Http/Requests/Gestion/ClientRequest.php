<?php

namespace App\Http\Requests\Gestion;

use App\Enums\StatutCompte;
use Illuminate\Validation\Rule;

class ClientRequest extends CompteRequest
{
    public function rules(): array
    {
        return [
            ...$this->reglesCompte($this->route('client')?->user_id),
            'adresse' => ['required', 'string', 'max:255'],
            'statut' => ['required', Rule::enum(StatutCompte::class)],
        ];
    }
}