<?php

namespace App\Models;

use App\Enums\StatutNote;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\NoteRetenueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Épreuve lue par un calcul : retenue ou non, et pourquoi. Chaque tentative garde sa ligne (F-CAL-008, REC-016). */
#[Fillable([
    'resultat_matiere_id',
    'epreuve_id',
    'statut',
    'valeur',
    'note_maximale',
    'poids',
    'coefficient_examen',
    'retenue',
    'note_convertie',
    'raison',
])]
class NoteRetenue extends Model
{
    /** @use HasFactory<NoteRetenueFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'notes_retenues';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'statut' => StatutNote::class,
            'valeur' => 'decimal:2',
            'note_maximale' => 'decimal:2',
            'poids' => 'decimal:2',
            'coefficient_examen' => 'decimal:2',
            'retenue' => 'boolean',
        ];
    }

    /** @return BelongsTo<ResultatMatiere, $this> */
    public function resultatMatiere(): BelongsTo
    {
        return $this->belongsTo(ResultatMatiere::class);
    }

    /** @return BelongsTo<Epreuve, $this> */
    public function epreuve(): BelongsTo
    {
        return $this->belongsTo(Epreuve::class);
    }
}
