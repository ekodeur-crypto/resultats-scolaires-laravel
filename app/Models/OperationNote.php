<?php

namespace App\Models;

use App\Enums\EtatSaisie;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\OperationNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Historique d’une feuille de notes : soumission, renvoi, validation, verrouillage (F-NOT-007). */
#[Fillable([
    'epreuve_classe_id',
    'user_id',
    'operation',
    'statut_avant',
    'statut_apres',
    'motif',
    'manquantes',
    'effectuee_le',
])]
class OperationNote extends Model
{
    /** @use HasFactory<OperationNoteFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'operations_notes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'statut_avant' => EtatSaisie::class,
            'statut_apres' => EtatSaisie::class,
            'manquantes' => 'integer',
            'effectuee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<EpreuveClasse, $this> */
    public function epreuveClasse(): BelongsTo
    {
        return $this->belongsTo(EpreuveClasse::class);
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
