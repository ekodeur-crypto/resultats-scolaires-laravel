<?php

namespace App\Actions\Concerns;

use App\Enums\StatutExamen;
use App\Models\Examen;
use App\Models\ExamenClasse;
use App\Models\OperationExamen;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Examens\Participants;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

/** Toute écriture dans un examen passe ici (F-EXA-006, RB-EXA-007, RB-EXA-008). */
trait ModifieExamen
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @var list<array<string, mixed>> */
    private array $changements = [];

    private bool $aRevalider = false;

    /**
     * Verrouille l'année et l'examen. Un examen clos ou annulé ne bouge plus.
     *
     * @template T
     *
     * @param  Closure(Examen): T  $operation
     * @return T
     */
    private function dansExamen(Examen $examen, Closure $operation): mixed
    {
        return $this->dansAnnee($examen->annee_scolaire_id, function () use ($examen, $operation): mixed {
            $actuel = Examen::query()->lockForUpdate()->findOrFail($examen->id);

            if (in_array($actuel->statut, [StatutExamen::Clos, StatutExamen::Annule], true)) {
                $this->refuser('examen', "Cet examen est {$actuel->statut->value} : il ne se modifie plus.");
            }

            return $operation($actuel);
        });
    }

    /**
     * Change la configuration. Un examen validé redevient un brouillon ; un examen ouvert demande un motif et, si le
     * changement touche les résultats, une nouvelle validation (RB-EXA-008).
     *
     * @template T
     *
     * @param  Closure(Examen): T  $operation
     * @return T
     */
    private function modifierExamen(User $auteur, Examen $examen, string $permission, ?string $motif, Closure $operation): mixed
    {
        $this->exigerToutLExamen($auteur, $permission, $examen);

        return $this->dansExamen($examen, function (Examen $actuel) use ($auteur, $permission, $motif, $operation): mixed {
            $avant = $actuel->statut;

            if ($avant === StatutExamen::Ouvert && blank($motif)) {
                $this->refuser('motif', 'Cet examen est ouvert : indiquez le motif du changement.');
            }

            [$this->changements, $this->aRevalider] = [[], false];
            $resultat = $operation($actuel);

            if ($this->changements === []) {
                return $resultat;
            }

            if ($avant === StatutExamen::Valide || ($avant === StatutExamen::Ouvert && $this->aRevalider)) {
                $this->enregistrer($auteur, $actuel, [
                    'statut' => $avant === StatutExamen::Valide ? StatutExamen::Brouillon : $avant,
                    'configuration_validee_le' => null,
                    'configuration_validee_par_id' => null,
                ], $permission, $motif);
            }

            if ($avant === StatutExamen::Ouvert) {
                Participants::preparerPresences($actuel);
            }

            $this->tracer($auteur, $actuel, $permission, $avant, $motif, $this->changements);

            return $resultat;
        });
    }

    /**
     * Enregistre un élément relu ou créé pendant l'opération, et retient ce qui a changé.
     *
     * @param  array<string, mixed>  $donnees
     * @param  list<string>  $sensibles  colonnes qui peuvent changer un résultat
     */
    private function changer(User $auteur, Model $modele, array $donnees, string $permission, ?string $motif, array $sensibles = []): void
    {
        $nouveau = ! $modele->exists;
        $this->enregistrer($auteur, $modele, $donnees, $permission, $motif);
        $colonnes = array_diff(array_keys($nouveau ? $modele->getAttributes() : $modele->getChanges()), ['id', 'created_at', 'updated_at']);

        if ($colonnes === []) {
            return;
        }

        $this->changements[] = ['element' => $modele->getTable().":{$modele->getKey()}", ...$modele->only($colonnes)];
        $this->aRevalider = $this->aRevalider || array_intersect($colonnes, $sensibles) !== [];
    }

    /** @param  array<int|string, mixed>|null  $changements */
    private function tracer(User $auteur, Examen $examen, string $operation, ?StatutExamen $avant, ?string $motif = null, ?array $changements = null): void
    {
        OperationExamen::query()->create([
            'examen_id' => $examen->id,
            'user_id' => $auteur->id,
            'operation' => $operation,
            'statut_avant' => $avant,
            'statut_apres' => $examen->statut,
            'motif' => $motif,
            'changements' => $changements,
            'effectuee_le' => now(),
        ]);
    }

    /**
     * Configurer un examen touche toutes ses classes : un droit limité à l'une d'elles ne suffit pas (SEC-003).
     *
     * @throws AuthorizationException
     */
    private function exigerToutLExamen(User $auteur, string $permission, Examen $examen): void
    {
        Autorisation::exiger($auteur, $permission, $examen);

        $atteintes = Autorisation::limiter(ExamenClasse::query()->where('examen_id', $examen->id), User::query()->findOrFail($auteur->id), $permission);

        if ($examen->classes()->where('active', true)->whereNotIn('id', $atteintes->select('id'))->exists()) {
            throw new AuthorizationException('Vous n’avez pas ce droit sur toutes les classes de cet examen.');
        }
    }

    /** @throws AuthorizationException */
    private function exigerClasse(User $auteur, string $permission, int $examenId, int $classeId): void
    {
        Autorisation::exiger($auteur, $permission, ExamenClasse::query()
            ->where(['examen_id' => $examenId, 'classe_annuelle_id' => $classeId, 'active' => true])->first()
            ?? $this->refuser('classe', 'Cette classe ne fait pas partie de l’examen.'));
    }
}
