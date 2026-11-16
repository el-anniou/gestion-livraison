<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnnulationPaiementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('annuler', $this->route('paiement'));
    }

    public function rules(): array
    {
        return [
            'motif_annulation' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['motif_annulation' => 'motif de l\'annulation'];
    }
}