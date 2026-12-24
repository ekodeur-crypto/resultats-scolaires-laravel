<?php

namespace App\Models;

use App\Enums\NatureExamen;
use App\Enums\RegleRattrapage;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\TypeExamenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Modèle d’examen de l’école : devoir, composition, examen blanc… (F-EXA-001). */
#[Fillable([
    'code',
    'libelle',
    'nature',
    'coefficient_defaut',
    'regle_rattrapage_defaut',
    'actif',
])]
class TypeExamen extends Model
{
    /** @use HasFactory<TypeExamenFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'types_examens';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'nature' => NatureExamen::class,
            'coefficient_defaut' => 'decimal:2',
            'regle_rattrapage_defaut' => RegleRattrapage::class,
            'actif' => 'boolean',
        ];
    }

    /** @return HasMany<Examen, $this> */
    public function examens(): HasMany
    {
        return $this->hasMany(Examen::class);
    }
}
