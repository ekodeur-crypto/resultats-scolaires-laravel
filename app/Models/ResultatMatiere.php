<?php

namespace App\Models;

use App\Enums\EtatResultat;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ResultatMatiereFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Moyenne et coefficient d’une matière dans un résultat (F-CAL-002). */
#[Fillable([
    'resultat_id',
    'matiere_id',
    'coefficient',
    'etat',
    'moyenne_exacte',
    'moyenne_officielle',
    'moyenne_classe',
    'moyenne_composition',
])]
class ResultatMatiere extends Model
{
    /** @use HasFactory<ResultatMatiereFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'resultats_matieres';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'coefficient' => 'decimal:2',
            'etat' => EtatResultat::class,
            'moyenne_officielle' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<Resultat, $this> */
    public function resultat(): BelongsTo
    {
        return $this->belongsTo(Resultat::class);
    }

    /** @return BelongsTo<Matiere, $this> */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    /** @return HasMany<NoteRetenue, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(NoteRetenue::class);
    }
}
