<?php

namespace App\Http\Requests;

use App\Enums\MotifEchec;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;

class EchecRequest extends FormRequest
{
        public function authorize(): bool
    {
        Gate::authorize('executer', $this->route('tournee'));

        return true;
    }

    public function rules(): array
    {
        return [
            'motif_echec' => ['required', Rule::enum(MotifEchec::class)],
            // Le motif « autre » doit être expliqué
            'commentaire' => ['nullable', 'string', 'max:1000', 'required_if:motif_echec,' . MotifEchec::AUTRE->value],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ];
    }

    public function attributes(): array
    {
        return ['motif_echec' => 'motif de l\'échec'];
    }
}