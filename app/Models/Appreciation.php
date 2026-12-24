<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\AppreciationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Appréciation d’un élève pour un trimestre, dans une matière ou générale (F-NOT-005, RB-NOT-012). */
#[Fillable([
    'inscription_id',
    'periode_id',
    'annee_scolaire_id',
    'matiere_id',
    'texte',
    'auteur_id',
])]
class Appreciation extends Model
{
    /** @use HasFactory<AppreciationFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'appreciations';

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

    /** @return BelongsTo<Matiere, $this> */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }
}
