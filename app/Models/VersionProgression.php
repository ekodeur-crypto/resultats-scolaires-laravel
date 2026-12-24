<?php

namespace App\Models;

use App\Enums\ValeurComparee;
use App\Models\Concerns\FigeApresValidation;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\VersionProgressionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/** Règles et parcours de l’école, versionnés : préparés, puis validés et figés (RB-CFG-002, RB-CFG-003). */
#[Fillable([
    'version',
    'valeur_comparee',
    'est_courante',
    'validee_le',
    'validee_par_id',
])]
class VersionProgression extends Model
{
    /** @use HasFactory<VersionProgressionFactory> */
    use FigeApresValidation, HasFactory, NonSupprimable;

    protected $table = 'versions_progression';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'valeur_comparee' => ValeurComparee::class,
            'est_courante' => 'boolean',
            'validee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function valideePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validee_par_id');
    }

    /** @return HasMany<RegleProgression, $this> */
    public function regles(): HasMany
    {
        return $this->hasMany(RegleProgression::class)->orderBy('ordre');
    }

    /** @return HasMany<ParcoursNiveau, $this> */
    public function parcours(): HasMany
    {
        return $this->hasMany(ParcoursNiveau::class)->orderBy('id');
    }

    public static function courante(): ?self
    {
        return self::query()->where('est_courante', true)->whereNotNull('validee_le')->first();
    }

    /** @return Collection<int, RegleProgression> règles de cette classe, dans l'ordre */
    public function reglesPour(ClasseAnnuelle $classe): Collection
    {
        return $this->plusPrecises($this->regles, $classe);
    }

    /** @return Collection<int, ParcoursNiveau> suites possibles après cette classe ; vide : parcours non configuré */
    public function suites(ClasseAnnuelle $classe): Collection
    {
        return $this->plusPrecises($this->parcours, $classe);
    }

    /**
     * Le groupe le plus précis s'applique seul : niveau et série, puis niveau, puis toute l'école.
     *
     * @template T of RegleProgression|ParcoursNiveau
     *
     * @param  Collection<int, T>  $lignes
     * @return Collection<int, T>
     */
    private function plusPrecises(Collection $lignes, ClasseAnnuelle $classe): Collection
    {
        foreach ([[$classe->niveau_id, $classe->serie_id], [$classe->niveau_id, null], [null, null]] as [$niveau, $serie]) {
            $groupe = $lignes->filter(fn (RegleProgression|ParcoursNiveau $l): bool => $l->niveau_id === $niveau && $l->serie_id === $serie);

            if ($groupe->isNotEmpty()) {
                return $groupe->values();
            }
        }

        return $lignes->take(0);
    }
}
