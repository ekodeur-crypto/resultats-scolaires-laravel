<?php

namespace App\Support\Autorisation;

use App\Enums\TypePerimetre;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\Examen;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Perimetre;
use App\Models\Serie;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/** Données visées par un droit que l'on accorde (MP-001 § 5.1) : tout l'établissement, une classe, un niveau… */
final readonly class Cible
{
    private function __construct(public TypePerimetre $type, public ?int $id = null) {}

    public static function etablissement(): self
    {
        return new self(TypePerimetre::Etablissement);
    }

    public static function sur(Model $cible): self
    {
        return new self(match ($cible::class) {
            AnneeScolaire::class => TypePerimetre::Annee,
            Niveau::class => TypePerimetre::Niveau,
            Serie::class => TypePerimetre::Serie,
            ClasseAnnuelle::class => TypePerimetre::Classe,
            Matiere::class => TypePerimetre::Matiere,
            Eleve::class => TypePerimetre::Eleve,
            Examen::class => TypePerimetre::Examen,
            default => throw new InvalidArgumentException('Aucun périmètre ne porte sur '.class_basename($cible).'.'),
        }, $cible->getKey());
    }

    public static function de(Perimetre $perimetre): self
    {
        $colonne = self::colonne($perimetre->type);

        return new self($perimetre->type, $colonne === null ? null : $perimetre->getAttribute($colonne));
    }

    /** @return array<string, int|TypePerimetre|null> colonnes de la table perimetres */
    public function attributs(): array
    {
        $colonne = self::colonne($this->type);

        return ['type' => $this->type] + ($colonne === null ? [] : [$colonne => $this->id]);
    }

    /** Vrai si ce périmètre contient toute la cible. Une classe est contenue dans son année, son niveau et sa série ; un examen, dans son année. */
    public function estDans(Perimetre $perimetre): bool
    {
        if ($perimetre->type === TypePerimetre::Etablissement) {
            return true;
        }

        $colonne = self::colonne($perimetre->type);

        if ($perimetre->type === $this->type) {
            return $perimetre->getAttribute($colonne) === $this->id;
        }

        if ($this->type === TypePerimetre::Examen) {
            return $perimetre->type === TypePerimetre::Annee
                && Examen::query()->whereKey($this->id)->where('annee_scolaire_id', $perimetre->annee_scolaire_id)->exists();
        }

        return $this->type === TypePerimetre::Classe
            && in_array($perimetre->type, [TypePerimetre::Annee, TypePerimetre::Niveau, TypePerimetre::Serie], true)
            && ClasseAnnuelle::query()->whereKey($this->id)->where($colonne, $perimetre->getAttribute($colonne))->exists();
    }

    /** Forme courte écrite au journal d'audit. */
    public function libelle(): string
    {
        return $this->type->value.($this->id === null ? '' : ":{$this->id}");
    }

    private static function colonne(TypePerimetre $type): ?string
    {
        return match ($type) {
            TypePerimetre::Annee => 'annee_scolaire_id',
            TypePerimetre::Niveau => 'niveau_id',
            TypePerimetre::Serie => 'serie_id',
            TypePerimetre::Classe => 'classe_annuelle_id',
            TypePerimetre::Matiere => 'matiere_id',
            TypePerimetre::Eleve => 'eleve_id',
            TypePerimetre::Examen => 'examen_id',
            TypePerimetre::Etablissement => null,
        };
    }
}
