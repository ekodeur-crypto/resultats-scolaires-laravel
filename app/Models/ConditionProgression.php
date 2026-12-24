<?php

namespace App\Models;

use App\Enums\Comparaison;
use App\Enums\MesureProgression;
use App\Models\Concerns\NonSupprimable;
use App\Models\Concerns\SuitVersionProgression;
use Database\Factories\ConditionProgressionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une mesure comparée à une valeur choisie par l’école (F-DEL-002). */
#[Fillable([
    'regle_progression_id',
    'mesure',
    'matiere_id',
    'numero_periode',
    'seuil',
    'comparaison',
    'valeur',
])]
class ConditionProgression extends Model
{
    /** @use HasFactory<ConditionProgressionFactory> */
    use HasFactory, NonSupprimable, SuitVersionProgression;

    protected $table = 'conditions_progression';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'mesure' => MesureProgression::class,
            'numero_periode' => 'integer',
            'seuil' => 'decimal:2',
            'comparaison' => Comparaison::class,
            'valeur' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<RegleProgression, $this> */
    public function regleProgression(): BelongsTo
    {
        return $this->belongsTo(RegleProgression::class);
    }

    /** @return BelongsTo<Matiere, $this> */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    protected function versionConcernee(): ?VersionProgression
    {
        return $this->regleProgression?->versionProgression;
    }
}
