<?php

namespace App\Models;

use App\Enums\PorteeCalcul;
use App\Enums\StatutCalcul;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\CalculFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Calcul des moyennes d’une classe pour un examen, une période ou l’année, avec les réglages utilisés (RB-CAL-011, RB-CAL-012, RB-ARC-003). */
#[Fillable([
    'annee_scolaire_id',
    'classe_annuelle_id',
    'portee',
    'examen_id',
    'periode_id',
    'version',
    'statut',
    'parametres_calcul_id',
    'base_commune',
    'empreinte',
    'motif',
    'calcule_par_id',
    'calcule_le',
    'motif_validation',
    'valide_par_id',
    'valide_le',
])]
class Calcul extends Model
{
    /** @use HasFactory<CalculFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'calculs';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'portee' => PorteeCalcul::class,
            'version' => 'integer',
            'statut' => StatutCalcul::class,
            'base_commune' => 'decimal:2',
            'calcule_le' => 'datetime',
            'valide_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<AnneeScolaire, $this> */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /** @return BelongsTo<ClasseAnnuelle, $this> */
    public function classeAnnuelle(): BelongsTo
    {
        return $this->belongsTo(ClasseAnnuelle::class);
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

    /** @return BelongsTo<ParametresCalcul, $this> */
    public function parametresCalcul(): BelongsTo
    {
        return $this->belongsTo(ParametresCalcul::class);
    }

    /** @return BelongsTo<User, $this> */
    public function calculePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'calcule_par_id');
    }

    /** @return BelongsTo<User, $this> */
    public function validePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par_id');
    }

    /** @return HasMany<Resultat, $this> */
    public function resultats(): HasMany
    {
        return $this->hasMany(Resultat::class);
    }
}
