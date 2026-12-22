<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\BaremeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Échelle de notation (RB-NOT-001). Bornes en décimal exact, lues comme des chaînes. */
#[Fillable([
    'libelle',
    'note_minimale',
    'note_maximale',
    'pas',
    'actif',
])]
class Bareme extends Model
{
    /** @use HasFactory<BaremeFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'baremes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'note_minimale' => 'decimal:2',
            'note_maximale' => 'decimal:2',
            'pas' => 'decimal:2',
            'actif' => 'boolean',
        ];
    }
}
