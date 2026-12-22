<?php

namespace App\Models;

use App\Enums\Sexe;
use App\Models\Concerns\EstUnePersonne;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\EleveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Dossier permanent de l'élève, unique et jamais supprimé (RB-ELE-001). */
#[Fillable([
    'user_id',
    'nom',
    'prenoms',
    'telephone',
    'courriel',
    'adresse',
    'matricule',
    'date_naissance',
    'lieu_naissance',
    'sexe',
    'identifiant_administratif',
    'ancien_identifiant',
    'fusionne_dans_id',
])]
class Eleve extends Model
{
    /** @use HasFactory<EleveFactory> */
    use EstUnePersonne, HasFactory, NonSupprimable;

    protected $table = 'eleves';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'sexe' => Sexe::class,
        ];
    }

    /** @return HasMany<Inscription, $this> */
    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }

    /** @return HasMany<AssociationParentale, $this> */
    public function associationsParentales(): HasMany
    {
        return $this->hasMany(AssociationParentale::class);
    }

    /** @return BelongsTo<Eleve, $this> */
    public function fusionneDans(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }
}
