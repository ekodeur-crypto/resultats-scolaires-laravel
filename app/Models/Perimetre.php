<?php

namespace App\Models;

use App\Enums\TypePerimetre;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\PerimetreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Limite un droit à une partie des données (MP-001 § 5, SEC-003, MCD H3) : un seul porteur, une seule cible. */
#[Fillable([
    'user_id',
    'delegation_id',
    'permission_id',
    'role_id',
    'type',
    'annee_scolaire_id',
    'niveau_id',
    'serie_id',
    'classe_annuelle_id',
    'matiere_id',
    'eleve_id',
    'examen_id',
    'debut',
    'fin',
    'revoque_le',
    'motif',
])]
class Perimetre extends Model
{
    /** @use HasFactory<PerimetreFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'perimetres';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => TypePerimetre::class,
            'debut' => 'date',
            'fin' => 'date',
            'revoque_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Delegation, $this> */
    public function delegation(): BelongsTo
    {
        return $this->belongsTo(Delegation::class);
    }

    /** @return BelongsTo<Permission, $this> */
    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class);
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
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

    /** @return BelongsTo<ClasseAnnuelle, $this> */
    public function classeAnnuelle(): BelongsTo
    {
        return $this->belongsTo(ClasseAnnuelle::class);
    }

    /** @return BelongsTo<Matiere, $this> */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    /** @return BelongsTo<Eleve, $this> */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class);
    }

    private const PORTEURS = ['delegation_id', 'permission_id', 'role_id'];

    private const CIBLES = [
        'annee' => 'annee_scolaire_id',
        'niveau' => 'niveau_id',
        'serie' => 'serie_id',
        'classe' => 'classe_annuelle_id',
        'matiere' => 'matiere_id',
        'eleve' => 'eleve_id',
        'examen' => 'examen_id',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $perimetre): void {
            $rempli = fn (string $colonne): bool => $perimetre->getAttribute($colonne) !== null;

            if (count(array_filter(self::PORTEURS, $rempli)) !== 1) {
                throw new LogicException('Un périmètre est porté par une délégation, une permission ou un rôle, un seul des trois.');
            }

            $attendue = $perimetre->type === TypePerimetre::Etablissement ? [] : [self::CIBLES[$perimetre->type->value]];

            if (array_values(array_filter(self::CIBLES, $rempli)) !== $attendue) {
                throw new LogicException('La cible du périmètre ne correspond pas à son type.');
            }
        });
    }

    public function estActif(?Carbon $date = null): bool
    {
        $date ??= now();
        $jour = $date->toDateString();

        return $this->debut->toDateString() <= $jour
            && ($this->fin === null || $this->fin->toDateString() >= $jour)
            && ($this->revoque_le === null || $date->lt($this->revoque_le));
    }
}
