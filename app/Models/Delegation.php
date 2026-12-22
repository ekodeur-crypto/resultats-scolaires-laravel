<?php

namespace App\Models;

use App\Enums\EtatDelegation;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\DelegationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;

/** Prêt de permissions d'un utilisateur à un autre, pour une durée (MP-001 § 4, SEC-008). */
#[Fillable([
    'delegant_id',
    'delegataire_id',
    'motif',
    'debut',
    'fin',
    'revoquee_le',
    'motif_revocation',
])]
class Delegation extends Model
{
    /** @use HasFactory<DelegationFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'delegations';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'debut' => 'datetime',
            'fin' => 'datetime',
            'revoquee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function delegant(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function delegataire(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsToMany<Permission, $this> */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'delegations_permissions');
    }

    /** @return HasMany<Perimetre, $this> */
    public function perimetres(): HasMany
    {
        return $this->hasMany(Perimetre::class);
    }

    /** L'état est calculé à chaque contrôle : aucune tâche planifiée n'est nécessaire (SEC-008). */
    public function etat(?Carbon $date = null): EtatDelegation
    {
        $date ??= now();

        return match (true) {
            $this->revoquee_le !== null && $date->gte($this->revoquee_le) => EtatDelegation::Revoquee,
            $this->fin !== null && $date->gte($this->fin) => EtatDelegation::Expiree,
            $date->lt($this->debut) => EtatDelegation::AVenir,
            default => EtatDelegation::Active,
        };
    }

    public function estActive(?Carbon $date = null): bool
    {
        return $this->etat($date) === EtatDelegation::Active;
    }

    /** Même règle que estActive(), appliquée dans la requête. */
    #[Scope]
    protected function actives(Builder $query, ?Carbon $date = null): void
    {
        $date ??= now();

        $query->where('debut', '<=', $date)
            ->where(fn (Builder $q) => $q->whereNull('fin')->orWhere('fin', '>', $date))
            ->where(fn (Builder $q) => $q->whereNull('revoquee_le')->orWhere('revoquee_le', '>', $date));
    }
}
