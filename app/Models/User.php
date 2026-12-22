<?php

namespace App\Models;

use App\Enums\StatutCompte;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Compte de connexion (« Utilisateur » du MCD). Le courriel est facultatif : on se connecte avec
 * l'identifiant (MCD H1). Le statut n'est pas assignable en masse : il change par une Action (SEC-007).
 */
#[Fillable(['name', 'identifiant', 'email', 'telephone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, NonSupprimable, Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'statut' => 'actif',
        'doit_changer_mot_de_passe' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'statut' => StatutCompte::class,
            'doit_changer_mot_de_passe' => 'boolean',
            'derniere_connexion' => 'datetime',
        ];
    }

    /** @return HasOne<Eleve, $this> */
    public function eleve(): HasOne
    {
        return $this->hasOne(Eleve::class);
    }

    /** @return HasOne<ParentEleve, $this> */
    public function parentEleve(): HasOne
    {
        return $this->hasOne(ParentEleve::class);
    }

    /** @return HasOne<Enseignant, $this> */
    public function enseignant(): HasOne
    {
        return $this->hasOne(Enseignant::class);
    }

    /** @return HasMany<Perimetre, $this> */
    public function perimetres(): HasMany
    {
        return $this->hasMany(Perimetre::class);
    }

    /** @return HasMany<Delegation, $this> */
    public function delegationsRecues(): HasMany
    {
        return $this->hasMany(Delegation::class, 'delegataire_id');
    }

    /** @return HasMany<Delegation, $this> */
    public function delegationsAccordees(): HasMany
    {
        return $this->hasMany(Delegation::class, 'delegant_id');
    }

    /** Compte de l'administration : proviseur, administrateur délégué ou profil administratif. */
    public function estAdministratif(): bool
    {
        return $this->roles->pluck('name')->diff(['enseignant', 'eleve', 'parent'])->isNotEmpty();
    }

    public function estActif(): bool
    {
        return $this->statut === StatutCompte::Actif;
    }
}
