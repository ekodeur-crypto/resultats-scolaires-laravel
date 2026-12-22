<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\MatiereFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Matière du catalogue. */
#[Fillable([
    'code',
    'libelle',
    'libelle_court',
    'actif',
])]
class Matiere extends Model
{
    /** @use HasFactory<MatiereFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'matieres';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    /** @return HasMany<MatiereEnseignee, $this> */
    public function matieresEnseignees(): HasMany
    {
        return $this->hasMany(MatiereEnseignee::class);
    }
}
