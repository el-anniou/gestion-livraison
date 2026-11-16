<?php

namespace App\Http\Requests;

use App\Enums\Priorite;
use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Enums\TypeLivraison;
use App\Models\Commande;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommandeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('post')
            ? $this->user()->can('create', Commande::class)
            : $this->user()->can('update', $this->route('commande'));
    }

    public function rules(): array
    {
        $estClient = $this->user()->aLeRole(Role::CLIENT);

        $regles = [
            // Seules les zones actives peuvent recevoir une commande
            'zone_id' => ['required', 'integer', Rule::exists('zones', 'id')->where('statut', StatutCompte::ACTIF->value)],
            'adresse_destination' => ['required', 'string', 'max:255'],
            'type_livraison' => ['required', Rule::enum(TypeLivraison::class)],
            'priorite' => ['required', Rule::enum(Priorite::class)],
        ];

        // Le point de prise en charge est saisi par le personnel ; pour un client, le système met l'adresse de l'agence
        if (! $estClient) {
            $regles['adresse_depart'] = ['required', 'string', 'max:255'];
        }

        if (! $this->isMethod('post')) {
            return $regles;
        }

        // Le client indique seulement où livrer : ses colis sont enregistrés par l'agent.
        // Tout champ « colis » envoyé par un client est donc ignoré.
        if ($estClient) {
            return $regles;
        }

        // Le personnel choisit un client actif et saisit au moins un colis
        $regles['client_id'] = ['required', 'integer', Rule::exists('clients', 'id')->where('statut', StatutCompte::ACTIF->value)];
        $regles['colis'] = ['required', 'array', 'min:1', 'max:20'];

        return $regles + ColisRequest::regles('colis.*.');
    }

    public function attributes(): array
    {
        return [
            'zone_id' => 'zone',
            'client_id' => 'client',
            'adresse_depart' => 'adresse de départ',
            'adresse_destination' => 'adresse de livraison',
            'type_livraison' => 'type de livraison',
            'colis' => 'colis',
            'colis.*.description' => 'description du colis',
            'colis.*.poids' => 'poids du colis',
            'colis.*.valeur_declaree' => 'valeur déclarée',
        ];
    }
}