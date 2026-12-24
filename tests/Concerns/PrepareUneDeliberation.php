<?php

namespace Tests\Concerns;

use App\Actions\Configuration\ValiderParametres;
use App\Actions\Deliberations\EnregistrerTypeDecision;
use App\Actions\Deliberations\PreparerDeliberation;
use App\Actions\Deliberations\PreparerProgression;
use App\Models\ClasseAnnuelle;
use App\Models\Decision;
use App\Models\Deliberation;
use App\Models\Inscription;
use App\Models\Niveau;
use App\Models\TypeDecision;
use App\Models\VersionProgression;

/** Règles d'exemple de la décision 0013, § 3 : 10 pour passer, 9 avec au plus une matière sous 8, sinon redoubler. */
trait PrepareUneDeliberation
{
    use CalculeDesResultats;

    private TypeDecision $admis;

    private TypeDecision $conditionnel;

    private TypeDecision $redoublant;

    private Niveau $cinquieme;

    private function preparerProgression(): void
    {
        $this->preparerCalculs();
        [$this->admis, $this->conditionnel, $this->redoublant] = [
            $this->type('Admis', 'niveau_suivant'), $this->type('Passage conditionnel', 'niveau_suivant'), $this->type('Redoublant', 'meme_niveau'),
        ];
        $this->cinquieme = Niveau::factory()->create(['libelle' => 'Cinquième', 'ordre' => 2]);
    }

    /** @param  array<string, mixed>  $options */
    private function type(string $libelle, string $effet, array $options = []): TypeDecision
    {
        return $this->fait(EnregistrerTypeDecision::class, ['libelle' => $libelle, 'effet' => $effet, ...$options]);
    }

    /** @return array<string, mixed> */
    private function regle(TypeDecision $type, array ...$conditions): array
    {
        return ['type_decision_id' => $type->id, 'conditions' => array_map(
            fn (array $c): array => ['mesure' => $c[0], 'comparaison' => $c[1], 'valeur' => $c[2], ...($c[3] ?? [])], $conditions)];
    }

    /** @return list<array<string, mixed>> */
    private function reglesExemple(): array
    {
        return [
            $this->regle($this->admis, ['moyenne_annee', 'au_moins', '10']),
            $this->regle($this->conditionnel, ['moyenne_annee', 'au_moins', '9'], ['matieres_sous', 'au_plus', '1', ['seuil' => '8']]),
            $this->regle($this->redoublant, ['moyenne_annee', 'moins_que', '9']),
        ];
    }

    /**
     * @param  ?list<array<string, mixed>>  $regles
     * @param  ?list<array<string, ?int>>  $parcours
     */
    private function enVigueur(?array $regles = null, ?array $parcours = null, string $valeur = 'affichee'): VersionProgression
    {
        $version = $this->fait(PreparerProgression::class, [
            'valeur_comparee' => $valeur, 'regles' => $regles ?? $this->reglesExemple(),
            'parcours' => $parcours ?? [['niveau_id' => $this->classeA->niveau_id, 'niveau_suivant_id' => $this->cinquieme->id]],
        ]);
        $this->fait(ValiderParametres::class, $version);

        return $version;
    }

    /** @param  list<array{Inscription, string, string}>  $notes  Maths (coef. 4) et Français (coef. 3) */
    private function anneeValidee(array $notes): void
    {
        $this->examenClos($notes);
        $this->officialiser($this->periode);
        $this->officialiser($this->annee);
    }

    private function deliberer(?ClasseAnnuelle $classe = null): Deliberation
    {
        return $this->fait(PreparerDeliberation::class, $classe ?? $this->classeA);
    }

    private function decision(?Inscription $eleve = null): Decision
    {
        return Decision::query()->where('inscription_id', ($eleve ?? $this->ama)->id)->sole();
    }
}
