<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\StatutCompte;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // role et statut ne sont volontairement PAS assignables en masse :
    // un formulaire ne doit jamais pouvoir choisir son propre rôle.
    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'telephone',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'statut' => StatutCompte::class,
        ];
    }

    public function aLeRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function estActif(): bool
    {
        return $this->statut === StatutCompte::ACTIF;
    }

        public function client(): HasOne
    {
        return $this->hasOne(Client::class);
    }

    public function livreur(): HasOne
    {
        return $this->hasOne(Livreur::class);
    }

    /** Changements de statut effectués par cet utilisateur. */
    public function historiquesStatuts(): HasMany
    {
        return $this->hasMany(HistoriqueStatut::class);
    }
}