<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\Tarif;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TarifRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->aLeRole(Role::ADMINISTRATEUR) ?? false;
    }

    public function rules(): array
    {
        return [
            'zone_id' => ['nullable', 'integer', 'exists:zones,id'],
            'poids_min' => ['required', 'numeric', 'min:0', 'max:1000'],
            'poids_max' => ['required', 'numeric', 'gt:poids_min', 'max:1000'],
            'prix' => ['required', 'integer', 'min:0', 'max:10000000'],
            'actif' => ['required', 'boolean'],
        ];
    }

    /** Une tranche active ne peut pas chevaucher une autre tranche active de la même zone. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || ! $this->boolean('actif')) {
                    return;
                }

                $chevauche = Tarif::query()
                    ->where('actif', true)
                    ->when(
                        $this->input('zone_id'),
                        fn ($q, $zone) => $q->where('zone_id', $zone),
                        fn ($q) => $q->whereNull('zone_id')
                    )
                    ->when($this->route('tarif'), fn ($q, $tarif) => $q->where('id', '!=', $tarif->id))
                    ->where('poids_min', '<', $this->input('poids_max'))
                    ->where('poids_max', '>', $this->input('poids_min'))
                    ->exists();

                if ($chevauche) {
                    $validator->errors()->add('poids_min', 'Cette tranche chevauche une tranche active de la même zone.');
                }
            },
        ];
    }
}