<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\ExamenMatiereFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Matière et coefficient d’une classe dans un examen, copiés à sa création (F-EXA-006, RB-PED-005). */
#[Fillable([
    'examen_id',
    'classe_annuelle_id',
    'matiere_id',
    'coefficient',
    'obligatoire',
    'active',
])]
class ExamenMatiere extends Model
{
    /** @use HasFactory<ExamenMatiereFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'examens_matieres';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'coefficient' => 'decimal:2',
            'obligatoire' => 'boolean',
            'active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class);
    }

    /** @return BelongsTo<ClasseAnnuelle, $this> */
    public function classeAnnuelle(): BelongsTo
    {
        return $this->belongsTo(ClasseAnnuelle::class);
    }

    /** @return BelongsTo<Matiere, $this> */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    protected static function booted(): void
    {
        static::saving(function (self $matiere): void {
            if ($matiere->coefficient !== null && $matiere->coefficient < 0) {
                throw new LogicException('Un coefficient n’est pas négatif (RB-PED-003, décision 0017).');
            }
        });
    }
}
