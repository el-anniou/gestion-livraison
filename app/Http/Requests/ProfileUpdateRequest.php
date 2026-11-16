<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            // RM01 : le téléphone est obligatoire pour un client et un livreur
            'telephone' => [
                Rule::requiredIf(fn () => $this->user()->aLeRole(Role::CLIENT, Role::LIVREUR)),
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9+() .-]{8,20}$/',
            ],
        ];
    }
}