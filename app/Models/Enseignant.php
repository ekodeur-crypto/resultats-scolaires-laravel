<?php

namespace App\Models;

use App\Enums\StatutEnseignant;
use App\Models\Concerns\EstUnePersonne;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\EnseignantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Fiche de l'enseignant (F-ENS). */
#[Fillable([
    'user_id',
    'nom',
    'prenoms',
    'telephone',
    'courriel',
    'adresse',
    'matricule',
    'statut',
    'situation_administrative',
])]
class Enseignant extends Model
{
    /** @use HasFactory<EnseignantFactory> */
    use EstUnePersonne, HasFactory, NonSupprimable;

    protected $table = 'enseignants';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'statut' => StatutEnseignant::class,
        ];
    }

    /** @return HasMany<Affectation, $this> */
    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class);
    }

    /** @return HasMany<ClasseAnnuelle, $this> */
    public function classesTitulaires(): HasMany
    {
        return $this->hasMany(ClasseAnnuelle::class, 'titulaire_id');
    }
}
