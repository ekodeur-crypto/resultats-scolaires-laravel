<?php

namespace App\Models;

use App\Enums\StatutAssociation;
use App\Models\Concerns\EstUnePersonne;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ParentEleveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Parent ou tuteur (« Parent » est un mot réservé de PHP, d'où ce nom). */
#[Fillable([
    'user_id',
    'nom',
    'prenoms',
    'telephone',
    'courriel',
    'adresse',
    'telephone_secondaire',
])]
class ParentEleve extends Model
{
    /** @use HasFactory<ParentEleveFactory> */
    use EstUnePersonne, HasFactory, NonSupprimable;

    protected $table = 'parents';

    /** @return HasMany<AssociationParentale, $this> */
    public function associations(): HasMany
    {
        return $this->hasMany(AssociationParentale::class, 'parent_id');
    }

    /**
     * Enfants visibles : associations actives seulement (RB-PAR-001).
     *
     * @return BelongsToMany<Eleve, $this>
     */
    public function enfants(): BelongsToMany
    {
        return $this->belongsToMany(Eleve::class, 'associations_parentales', 'parent_id', 'eleve_id')
            ->wherePivot('statut', StatutAssociation::Active->value);
    }
}
