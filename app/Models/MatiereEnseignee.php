<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\MatiereEnseigneeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/** Matière enseignée une année à une classe, une série ou un niveau (RB-PED-001). */
#[Fillable([
    'annee_scolaire_id',
    'matiere_id',
    'classe_annuelle_id',
    'niveau_id',
    'serie_id',
    'bareme_id',
    'obligatoire',
    'ordre_affichage',
])]
class MatiereEnseignee extends Model
{
    /** @use HasFactory<MatiereEnseigneeFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'matieres_enseignees';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'obligatoire' => 'boolean',
            'ordre_affichage' => 'integer',
        ];
    }

    /** @return BelongsTo<AnneeScolaire, $this> */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /** @return BelongsTo<Matiere, $this> */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    /** @return BelongsTo<ClasseAnnuelle, $this> */
    public function classeAnnuelle(): BelongsTo
    {
        return $this->belongsTo(ClasseAnnuelle::class);
    }

    /** @return BelongsTo<Niveau, $this> */
    public function niveau(): BelongsTo
    {
        return $this->belongsTo(Niveau::class);
    }

    /** @return BelongsTo<Serie, $this> */
    public function serie(): BelongsTo
    {
        return $this->belongsTo(Serie::class);
    }

    /** @return BelongsTo<Bareme, $this> */
    public function bareme(): BelongsTo
    {
        return $this->belongsTo(Bareme::class);
    }

    /** @return HasMany<Coefficient, $this> */
    public function coefficients(): HasMany
    {
        return $this->hasMany(Coefficient::class);
    }

    protected static function booted(): void
    {
        static::saving(function (self $matiere): void {
            if ($matiere->classe_annuelle_id === null && $matiere->niveau_id === null && $matiere->serie_id === null) {
                throw new LogicException('Une matière enseignée vise une classe, une série ou un niveau (RB-PED-001).');
            }
        });
    }

    /** Coefficient en vigueur à une date, en chaîne décimale exacte, ou null s'il n'y en a pas. */
    public function coefficientAu(Carbon $date): ?string
    {
        return $this->coefficients()->enVigueur($date)->orderByDesc('applicable_du')->first()?->valeur;
    }
}
