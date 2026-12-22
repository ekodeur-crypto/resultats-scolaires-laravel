<?php

namespace App\Models;

use App\Enums\LienParental;
use App\Enums\StatutAssociation;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\AssociationParentaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lien parent-élève : seule une association active donne accès (RB-PAR-001, RB-PAR-005). */
#[Fillable([
    'parent_id',
    'eleve_id',
    'lien',
    'contact_principal',
    'statut',
    'debut',
    'fin',
    'motif_fin',
])]
class AssociationParentale extends Model
{
    /** @use HasFactory<AssociationParentaleFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'associations_parentales';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'lien' => LienParental::class,
            'contact_principal' => 'boolean',
            'statut' => StatutAssociation::class,
            'debut' => 'date',
            'fin' => 'date',
        ];
    }

    /** @return BelongsTo<ParentEleve, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(ParentEleve::class, 'parent_id');
    }

    /** @return BelongsTo<Eleve, $this> */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }
}
