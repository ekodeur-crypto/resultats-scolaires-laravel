<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\ExamenClasseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Classe concernée par un examen. Retirée, la ligne reste (F-EXA-002). */
#[Fillable([
    'examen_id',
    'classe_annuelle_id',
    'annee_scolaire_id',
    'active',
])]
class ExamenClasse extends Model
{
    /** @use HasFactory<ExamenClasseFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'examens_classes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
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
}
