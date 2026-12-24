<?php

namespace App\Models;

use App\Enums\MethodeGenerale;
use App\Enums\MethodeMoyenne;
use App\Enums\ModePresentation;
use App\Enums\NatureExamen;
use App\Enums\NumerotationRang;
use App\Models\Concerns\FigeApresValidation;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ParametresCalculFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Méthodes de moyenne, présentation et rangs, versionnées (RB-CAL-001 à 015, RB-CFG-003). */
#[Fillable([
    'version',
    'methode_moyenne_matiere',
    'methode_moyenne_generale',
    'mode_presentation',
    'nombre_decimales',
    'numerotation_ex_aequo',
    'poids_periodes',
    'poids_classe',
    'poids_composition',
    'est_courante',
    'validee_le',
    'validee_par_id',
])]
class ParametresCalcul extends Model
{
    /** @use HasFactory<ParametresCalculFactory> */
    use FigeApresValidation, HasFactory, NonSupprimable;

    protected $table = 'parametres_calcul';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'methode_moyenne_matiere' => MethodeMoyenne::class,
            'methode_moyenne_generale' => MethodeGenerale::class,
            'mode_presentation' => ModePresentation::class,
            'nombre_decimales' => 'integer',
            'numerotation_ex_aequo' => NumerotationRang::class,
            'poids_periodes' => 'array',
            'poids_classe' => 'decimal:2',
            'poids_composition' => 'decimal:2',
            'est_courante' => 'boolean',
            'validee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function valideePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validee_par_id');
    }

    /** Poids d'une période dans l'année (F-CAL-008). Sans réglage, toutes comptent autant (décision 0012, R4). */
    public function poidsPeriode(int $numero): string
    {
        return $this->poids_periodes[$numero] ?? '1';
    }

    /**
     * Poids de la moyenne de classe et de la composition dans une matière (décision 0017).
     *
     * @return ?array<string, string> par nature d'examen ; null : toutes les notes comptent ensemble
     */
    public function poidsNatures(): ?array
    {
        return $this->poids_classe === null || $this->poids_composition === null ? null
            : [NatureExamen::Classe->value => $this->poids_classe, NatureExamen::Composition->value => $this->poids_composition];
    }

    /** @return HasMany<CritereDepartage, $this> */
    public function criteresDepartage(): HasMany
    {
        return $this->hasMany(CritereDepartage::class)->orderBy('ordre');
    }
}
