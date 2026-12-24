<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\SourceResultatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Résultat de période qui entre dans un résultat annuel, avec son poids (F-CAL-008). */
#[Fillable([
    'resultat_id',
    'source_id',
    'poids',
])]
class SourceResultat extends Model
{
    /** @use HasFactory<SourceResultatFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'sources_resultats';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'poids' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Resultat, $this> */
    public function resultat(): BelongsTo
    {
        return $this->belongsTo(Resultat::class);
    }

    /** @return BelongsTo<Resultat, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Resultat::class, 'source_id');
    }
}
