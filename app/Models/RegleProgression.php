<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use App\Models\Concerns\SuitVersionProgression;
use Database\Factories\RegleProgressionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Si toutes les conditions sont vraies, proposer cette décision (F-DEL-002). */
#[Fillable([
    'version_progression_id',
    'ordre',
    'niveau_id',
    'serie_id',
    'type_decision_id',
])]
class RegleProgression extends Model
{
    /** @use HasFactory<RegleProgressionFactory> */
    use HasFactory, NonSupprimable, SuitVersionProgression;

    protected $table = 'regles_progression';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'ordre' => 'integer',
        ];
    }

    /** @return BelongsTo<VersionProgression, $this> */
    public function versionProgression(): BelongsTo
    {
        return $this->belongsTo(VersionProgression::class);
    }

    /** @return BelongsTo<Niveau, $this> */
    public function niveau(): BelongsTo
    {
        return $this->belongsTo(Niveau::class);
    }

    /** @return BelongsTo<Serie, $this> */
    public function serie(): BelongsTo
    {
        return $this->belongsTo(Serie::class);
    }

    /** @return BelongsTo<TypeDecision, $this> */
    public function typeDecision(): BelongsTo
    {
        return $this->belongsTo(TypeDecision::class);
    }

    /** @return HasMany<ConditionProgression, $this> */
    public function conditions(): HasMany
    {
        return $this->hasMany(ConditionProgression::class);
    }

    protected function versionConcernee(): ?VersionProgression
    {
        return $this->versionProgression;
    }
}
