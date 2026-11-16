<?php

namespace App\Http\Requests;

use App\Enums\ModePaiement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PaiementRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Gate::authorize conserve le code de la Policy : 404 pour un livreur étranger, 403 sinon
        Gate::authorize('encaisser', $this->route('commande'));

        return true;
    }

    public function rules(): array
    {
        return [
            // Le contrôle métier (égal au montant de la commande, RM07) est fait par PaiementService
            'montant' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'mode_paiement' => ['required', Rule::enum(ModePaiement::class)],
            // Réservé au personnel (ignoré pour un livreur) : paiement annoncé, à vérifier
            'a_verifier' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['mode_paiement' => 'mode de paiement'];
    }
}