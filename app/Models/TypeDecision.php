<?php

namespace App\Models;

use App\Enums\EffetDecision;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\TypeDecisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Décision créée par l’école, avec ses mots : « Admis », « Redoublant »… (F-DEL-002). */
#[Fillable([
    'libelle',
    'effet',
    'justification_obligatoire',
    'ordre',
    'active',
])]
class TypeDecision extends Model
{
    /** @use HasFactory<TypeDecisionFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'types_decisions';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'effet' => EffetDecision::class,
            'justification_obligatoire' => 'boolean',
            'ordre' => 'integer',
            'active' => 'boolean',
        ];
    }

    /** @return HasMany<RegleProgression, $this> */
    public function regles(): HasMany
    {
        return $this->hasMany(RegleProgression::class);
    }
}
