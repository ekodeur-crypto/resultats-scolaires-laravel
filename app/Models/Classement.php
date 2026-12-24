<?php

namespace App\Models;

use App\Enums\PerimetreClassement;
use App\Enums\PorteeCalcul;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ClassementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Classement d’une classe, d’un niveau ou d’une série, en moyenne générale ou dans une matière (F-CAL-006, RB-CAL-013). */
#[Fillable([
    'annee_scolaire_id',
    'portee',
    'examen_id',
    'periode_id',
    'perimetre',
    'classe_annuelle_id',
    'niveau_id',
    'serie_id',
    'matiere_id',
    'version',
    'effectif',
    'parametres_calcul_id',
    'genere_par_id',
    'genere_le',
])]
class Classement extends Model
{
    /** @use HasFactory<ClassementFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'classements';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'portee' => PorteeCalcul::class,
            'perimetre' => PerimetreClassement::class,
            'version' => 'integer',
            'effectif' => 'integer',
            'genere_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<AnneeScolaire, $this> */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class);
    }

    /** @return BelongsTo<Periode, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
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

    /** @return BelongsTo<Matiere, $this> */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    /** @return BelongsTo<ParametresCalcul, $this> */
    public function parametresCalcul(): BelongsTo
    {
        return $this->belongsTo(ParametresCalcul::class);
    }

    /** @return BelongsTo<User, $this> */
    public function generePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'genere_par_id');
    }

    /** @return HasMany<Rang, $this> */
    public function rangs(): HasMany
    {
        return $this->hasMany(Rang::class);
    }
}
