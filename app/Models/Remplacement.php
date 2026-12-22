<?php

namespace App\Models;

use App\Enums\NatureRemplacement;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\RemplacementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Relie l'affectation remplacée à la nouvelle, sans toucher à l'ancienne (RB-ENS-004, RB-ENS-005). */
#[Fillable([
    'remplacee_id',
    'remplacante_id',
    'nature',
    'debut',
    'fin',
    'responsabilites_transferees',
    'motif',
])]
class Remplacement extends Model
{
    /** @use HasFactory<RemplacementFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'remplacements';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'nature' => NatureRemplacement::class,
            'debut' => 'date',
            'fin' => 'date',
        ];
    }

    /** @return BelongsTo<Affectation, $this> */
    public function remplacee(): BelongsTo
    {
        return $this->belongsTo(Affectation::class);
    }

    /** @return BelongsTo<Affectation, $this> */
    public function remplacante(): BelongsTo
    {
        return $this->belongsTo(Affectation::class);
    }
}
