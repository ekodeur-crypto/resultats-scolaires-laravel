<?php

namespace App\Models;

use App\Enums\StatutVersion;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\VersionProfilFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Permission\Models\Permission;

/** Version des droits d'un profil : les droits ne changent qu'à son application (RB-ADM-005, MCD H2). */
#[Fillable([
    'profil_administratif_id',
    'numero',
    'statut',
    'motif',
    'appliquee_le',
])]
class VersionProfil extends Model
{
    /** @use HasFactory<VersionProfilFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'versions_profils';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'statut' => StatutVersion::class,
            'appliquee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<ProfilAdministratif, $this> */
    public function profil(): BelongsTo
    {
        return $this->belongsTo(ProfilAdministratif::class, 'profil_administratif_id');
    }

    /** @return BelongsToMany<Permission, $this> */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'versions_profils_permissions');
    }
}
