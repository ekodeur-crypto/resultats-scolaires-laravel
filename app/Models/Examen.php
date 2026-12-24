<?php

namespace App\Models;

use App\Enums\ActionHorsBareme;
use App\Enums\NatureExamen;
use App\Enums\RegleRattrapage;
use App\Enums\RegleStatut;
use App\Enums\StatutExamen;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ExamenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Examen et sa configuration, conservée avec lui (F-EXA-002, F-EXA-006, RB-EXA-001 à 007). */
#[Fillable([
    'annee_scolaire_id',
    'periode_id',
    'type_examen_id',
    'code',
    'intitule',
    'date_debut',
    'date_fin',
    'statut',
    'nature',
    'coefficient',
    'base_commune',
    'regle_absence_justifiee',
    'regle_absence_injustifiee',
    'regle_dispense',
    'regle_non_evalue',
    'note_hors_bareme',
    'regle_rattrapage',
    'parametres_notation_id',
    'parametres_calcul_id',
    'configuration_validee_le',
    'configuration_validee_par_id',
])]
class Examen extends Model
{
    /** @use HasFactory<ExamenFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'examens';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'nature' => NatureExamen::class,
            'date_debut' => 'date',
            'date_fin' => 'date',
            'statut' => StatutExamen::class,
            'coefficient' => 'decimal:2',
            'base_commune' => 'decimal:2',
            'regle_absence_justifiee' => RegleStatut::class,
            'regle_absence_injustifiee' => RegleStatut::class,
            'regle_dispense' => RegleStatut::class,
            'regle_non_evalue' => RegleStatut::class,
            'note_hors_bareme' => ActionHorsBareme::class,
            'regle_rattrapage' => RegleRattrapage::class,
            'configuration_validee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<AnneeScolaire, $this> */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /** @return BelongsTo<Periode, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    /** @return BelongsTo<TypeExamen, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(TypeExamen::class, 'type_examen_id');
    }

    /** @return BelongsTo<ParametresNotation, $this> */
    public function parametresNotation(): BelongsTo
    {
        return $this->belongsTo(ParametresNotation::class);
    }

    /** @return BelongsTo<ParametresCalcul, $this> */
    public function parametresCalcul(): BelongsTo
    {
        return $this->belongsTo(ParametresCalcul::class);
    }

    /** @return BelongsTo<User, $this> */
    public function configurationValideePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'configuration_validee_par_id');
    }

    /** @return HasMany<ExamenClasse, $this> */
    public function classes(): HasMany
    {
        return $this->hasMany(ExamenClasse::class);
    }

    /** @return HasMany<ExamenMatiere, $this> */
    public function matieres(): HasMany
    {
        return $this->hasMany(ExamenMatiere::class);
    }

    /** @return HasMany<SessionExamen, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(SessionExamen::class);
    }

    /** @return HasMany<Epreuve, $this> */
    public function epreuves(): HasMany
    {
        return $this->hasMany(Epreuve::class);
    }

    /** @return HasMany<Participation, $this> */
    public function participations(): HasMany
    {
        return $this->hasMany(Participation::class);
    }

    /** @return HasMany<OperationExamen, $this> */
    public function operations(): HasMany
    {
        return $this->hasMany(OperationExamen::class);
    }
}
