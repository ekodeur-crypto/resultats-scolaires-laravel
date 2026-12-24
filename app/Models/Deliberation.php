<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\DeliberationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Délibération de fin d’année d’une classe : son calcul annuel et les règles appliquées (F-DEL-001, RB-DEL-001). */
#[Fillable([
    'classe_annuelle_id',
    'calcul_id',
    'version_progression_id',
    'preparee_par_id',
    'preparee_le',
])]
class Deliberation extends Model
{
    /** @use HasFactory<DeliberationFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'deliberations';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'preparee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<ClasseAnnuelle, $this> */
    public function classeAnnuelle(): BelongsTo
    {
        return $this->belongsTo(ClasseAnnuelle::class);
    }

    /** @return BelongsTo<Calcul, $this> */
    public function calcul(): BelongsTo
    {
        return $this->belongsTo(Calcul::class);
    }

    /** @return BelongsTo<VersionProgression, $this> */
    public function versionProgression(): BelongsTo
    {
        return $this->belongsTo(VersionProgression::class);
    }

    /** @return BelongsTo<User, $this> */
    public function prepareePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'preparee_par_id');
    }

    /** @return HasMany<Decision, $this> */
    public function decisions(): HasMany
    {
        return $this->hasMany(Decision::class);
    }
}
