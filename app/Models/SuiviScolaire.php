<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\SuiviScolaireFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Retards, absences, félicitations… d'un élève pour une période, selon les rubriques du bulletin de l'école (décision 0017). */
#[Fillable([
    'inscription_id',
    'periode_id',
    'annee_scolaire_id',
    'valeurs',
    'distinctions',
    'auteur_id',
])]
class SuiviScolaire extends Model
{
    /** @use HasFactory<SuiviScolaireFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'suivis_scolaires';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'valeurs' => 'array',
            'distinctions' => 'array',
        ];
    }

    /** @return BelongsTo<Inscription, $this> */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    /** @return BelongsTo<Periode, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }
}
