<?php

namespace App\Models;

use App\Enums\NatureResultat;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ResultatAnterieurFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Résultat obtenu dans un autre établissement, dans son barème d'origine (RB-ELE-008, RB-NOT-002). */
#[Fillable([
    'inscription_id',
    'matiere_id',
    'etablissement_origine',
    'periode_origine',
    'matiere_origine',
    'nature',
    'valeur',
    'note_maximale',
])]
class ResultatAnterieur extends Model
{
    /** @use HasFactory<ResultatAnterieurFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'resultats_anterieurs';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'nature' => NatureResultat::class,
            'valeur' => 'decimal:3',
            'note_maximale' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Inscription, $this> */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    /** @return BelongsTo<Matiere, $this> */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }
}
