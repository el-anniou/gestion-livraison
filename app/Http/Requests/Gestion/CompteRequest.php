<?php

namespace App\Http\Requests\Gestion;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Règles communes à la saisie d'un compte client ou livreur. */
abstract class CompteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->aLeRole(Role::ADMINISTRATEUR, Role::AGENT) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
        }
    }

    /** $userId : compte existant à ignorer pour l'unicité de l'e-mail (modification). */
    protected function reglesCompte(?int $userId): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            // RM01 : un client ou un livreur doit avoir un téléphone valide
            'telephone' => ['required', 'string', 'max:20', 'regex:/^[0-9+() .-]{8,20}$/'],
            // Obligatoire à la création ; en modification, vide = inchangé
            'password' => [$userId ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ];
    }
}