<?php

namespace App\Models;

use App\Enums\StatutInscription;
use App\Enums\TypeInscription;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\InscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Inscription d'un élève pour une année (RB-ELE-003, MCD H7). */
#[Fillable([
    'eleve_id',
    'annee_scolaire_id',
    'classe_annuelle_id',
    'type',
    'statut',
    'date_inscription',
    'date_effet',
    'decision_administrative',
    'validee_le',
    'decision_id',
])]
class Inscription extends Model
{
    /** @use HasFactory<InscriptionFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'inscriptions';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => TypeInscription::class,
            'statut' => StatutInscription::class,
            'date_inscription' => 'date',
            'date_effet' => 'date',
            'validee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<Eleve, $this> */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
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

    /** Décision qui a préparé cette inscription (RB-DEL-008). @return BelongsTo<Decision, $this> */
    public function decision(): BelongsTo
    {
        return $this->belongsTo(Decision::class);
    }

    /** @return HasMany<ChangementClasse, $this> */
    public function changementsClasse(): HasMany
    {
        return $this->hasMany(ChangementClasse::class);
    }

    /** @return HasOne<Depart, $this> */
    public function depart(): HasOne
    {
        return $this->hasOne(Depart::class);
    }

    /** @return HasMany<ResultatAnterieur, $this> */
    public function resultatsAnterieurs(): HasMany
    {
        return $this->hasMany(ResultatAnterieur::class);
    }
}
