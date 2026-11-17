<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class InscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    /** Seuls ces champs sont retenus par validated() : un « role » ou un « statut » envoyé en plus est ignoré. */
    public function rules(): array
    {
        return [
            'prenom' => ['required', 'string', 'max:100'],
            'nom' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            // Obligatoire pour un client (règle RM01)
            'telephone' => ['required', 'string', 'max:20', 'regex:/^[0-9 +().-]{6,20}$/'],
            'adresse' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return [
            'prenom' => 'prénom',
            'nom' => 'nom',
            'email' => 'adresse e-mail',
            'telephone' => 'téléphone',
            'adresse' => 'adresse',
            'password' => 'mot de passe',
        ];
    }
}