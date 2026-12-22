<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\DepartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Départ d'un élève : le dossier permanent reste (RB-ELE-009). */
#[Fillable([
    'inscription_id',
    'date',
    'motif',
    'situation_administrative',
])]
class Depart extends Model
{
    /** @use HasFactory<DepartFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'departs';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /** @return BelongsTo<Inscription, $this> */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }
}
