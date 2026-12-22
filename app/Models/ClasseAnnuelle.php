<?php

namespace App\Models;

use App\Enums\StatutClasse;
use App\Enums\StatutInscription;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ClasseAnnuelleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Classe ouverte pour une année : garde son libellé, son niveau, sa série et son titulaire (MCD H4). */
#[Fillable([
    'classe_id',
    'annee_scolaire_id',
    'niveau_id',
    'serie_id',
    'titulaire_id',
    'libelle',
    'effectif_maximum',
    'statut',
])]
class ClasseAnnuelle extends Model
{
    /** @use HasFactory<ClasseAnnuelleFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'classes_annuelles';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'effectif_maximum' => 'integer',
            'statut' => StatutClasse::class,
        ];
    }

    /** @return BelongsTo<Classe, $this> */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    /** @return BelongsTo<AnneeScolaire, $this> */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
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

    /** @return BelongsTo<Enseignant, $this> */
    public function titulaire(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class);
    }

    /** @return HasMany<Inscription, $this> */
    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }

    /** @return HasMany<Affectation, $this> */
    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class);
    }

    /** @return HasMany<MatiereEnseignee, $this> */
    public function matieresEnseignees(): HasMany
    {
        return $this->hasMany(MatiereEnseignee::class);
    }

    /** Nombre d'élèves dont l'inscription est validée (RB-ELE-004). */
    public function effectif(): int
    {
        return $this->inscriptions()->where('statut', StatutInscription::Validee)->count();
    }
}
