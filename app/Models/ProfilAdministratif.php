<?php

namespace App\Models;

use App\Enums\StatutVersion;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ProfilAdministratifFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Permission\Models\Role;

/** Profil administratif (censeur, secrétaire…) : il pilote son propre rôle Spatie (F-ADM-003, RB-ADM-005). */
#[Fillable([
    'role_id',
    'nom',
    'description',
    'actif',
])]
class ProfilAdministratif extends Model
{
    /** @use HasFactory<ProfilAdministratifFactory> */
    use HasFactory, NonSupprimable;

    /** Le rôle Spatie d'un profil ne peut pas être confondu avec un rôle de référence. */
    public const PREFIXE_ROLE = 'profil-';

    protected $table = 'profils_administratifs';

    /** @var array<string, mixed> */
    protected $attributes = ['actif' => true];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** @return HasMany<VersionProfil, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(VersionProfil::class);
    }

    /**
     * Version dont les droits sont en vigueur ; la base n'en accepte qu'une par profil.
     *
     * @return HasOne<VersionProfil, $this>
     */
    public function versionAppliquee(): HasOne
    {
        return $this->hasOne(VersionProfil::class)->where('statut', StatutVersion::Appliquee);
    }
}
