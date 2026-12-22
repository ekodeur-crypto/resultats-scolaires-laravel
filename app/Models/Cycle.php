<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\CycleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Cycle d'enseignement. */
#[Fillable([
    'libelle',
    'ordre',
])]
class Cycle extends Model
{
    /** @use HasFactory<CycleFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'cycles';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'ordre' => 'integer',
        ];
    }

    /** @return HasMany<Niveau, $this> */
    public function niveaux(): HasMany
    {
        return $this->hasMany(Niveau::class);
    }
}
