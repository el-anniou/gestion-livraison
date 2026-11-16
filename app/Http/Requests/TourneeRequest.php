<?php

namespace App\Http\Requests;

use App\Models\Tournee;
use Illuminate\Foundation\Http\FormRequest;

class TourneeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('post')
            ? $this->user()->can('create', Tournee::class)
            : $this->user()->can('update', $this->route('tournee'));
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
        return [
            // Le statut du livreur (RM02) et les chevauchements (RM10) sont contrôlés par AffectationService
            'livreur_id' => ['required', 'integer', 'exists:livreurs,id'],
            'date_tournee' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'heure_depart' => ['required', 'date_format:H:i:s'],
            'heure_fin' => ['required', 'date_format:H:i:s', 'after:heure_depart'],
        ];
    }

    public function attributes(): array
    {
        return [
            'livreur_id' => 'livreur',
            'date_tournee' => 'date de la tournée',
            'heure_depart' => 'heure de départ',
            'heure_fin' => 'heure de fin',
        ];
    }
}