<?php

namespace App\Http\Requests;

use App\Models\Tournee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AffectationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Tournee::class);
    }

    /** Les champs <input type="time"> envoient « HH:MM » : on les normalise en « HH:MM:SS ». */
    protected function prepareForValidation(): void
    {
        foreach (['heure_depart', 'heure_fin'] as $champ) {
            $valeur = $this->input($champ);

            if (is_string($valeur) && preg_match('/^\d{2}:\d{2}$/', $valeur)) {
                $this->merge([$champ => $valeur . ':00']);
            }
        }
    }

    public function rules(): array
    {
        $existante = $this->input('mode') === 'existante';
        $nouvelle = $this->input('mode') === 'nouvelle';

        return [
            'commandes' => ['required', 'array', 'min:1', 'max:50'],
            'commandes.*' => ['integer', 'distinct', 'exists:commandes,id'],
            'mode' => ['required', Rule::in(['existante', 'nouvelle'])],

            // Tournée existante
            'tournee_id' => [Rule::requiredIf($existante), 'nullable', 'integer', 'exists:tournees,id'],

            // Nouvelle tournée : mêmes règles de forme que TourneeRequest (RM02 et RM10 sont contrôlées par le service)
            'livreur_id' => [Rule::requiredIf($nouvelle), 'nullable', 'integer', 'exists:livreurs,id'],
            'date_tournee' => [Rule::requiredIf($nouvelle), 'nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'heure_depart' => [Rule::requiredIf($nouvelle), 'nullable', 'date_format:H:i:s'],
            'heure_fin' => [Rule::requiredIf($nouvelle), 'nullable', 'date_format:H:i:s', 'after:heure_depart'],
        ];
    }

    public function attributes(): array
    {
        return [
            'commandes' => 'commandes',
            'tournee_id' => 'tournée',
            'livreur_id' => 'livreur',
            'date_tournee' => 'date de la tournée',
            'heure_depart' => 'heure de départ',
            'heure_fin' => 'heure de fin',
        ];
    }
}