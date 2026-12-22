<?php

namespace App\Models;

use App\Enums\StatutReprise;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\RepriseConfigurationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Reprise sélective d'une année vers une autre, sans aucun élève (RB-ANN-003, RB-ANN-004). */
#[Fillable([
    'source_id',
    'cible_id',
    'elements',
    'statut',
    'validee_le',
])]
class RepriseConfiguration extends Model
{
    /** @use HasFactory<RepriseConfigurationFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'reprises_configuration';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'elements' => 'array',
            'statut' => StatutReprise::class,
            'validee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<AnneeScolaire, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /** @return BelongsTo<AnneeScolaire, $this> */
    public function cible(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }
}
