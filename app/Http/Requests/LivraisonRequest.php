<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LivraisonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('executer', $this->route('tournee'));
    }

    public function rules(): array
    {
        return [
            'nom_receptionnaire' => ['required', 'string', 'max:150'],
            'commentaire' => ['nullable', 'string', 'max:1000'],
            // Coordonnées GPS facultatives, mais toujours fournies ensemble
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ];
    }

    public function attributes(): array
    {
        return ['nom_receptionnaire' => 'nom du réceptionnaire'];
    }
}