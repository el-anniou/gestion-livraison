<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UtilisateurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->aLeRole(Role::ADMINISTRATEUR) ?? false;
    }

    public function rules(): array
    {
        $cible = $this->route('utilisateur');

        return [
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($cible?->id)],
            // Facultatif pour le personnel (il est obligatoire pour les clients et les livreurs)
            'telephone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 +().-]{6,20}$/'],
            // Les rôles CLIENT et LIVREUR ne s'attribuent pas ici : ils ont leurs propres écrans
            'role' => ['required', Rule::in([Role::ADMINISTRATEUR->value, Role::AGENT->value])],
            'password' => $cible
                ? ['nullable', 'confirmed', Password::defaults()]
                : ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return [
            'nom' => 'nom',
            'prenom' => 'prénom',
            'email' => 'adresse e-mail',
            'telephone' => 'téléphone',
            'role' => 'rôle',
            'password' => 'mot de passe',
        ];
    }
}