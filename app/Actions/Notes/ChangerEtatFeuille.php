<?php

namespace App\Actions\Notes;

use App\Actions\Concerns\ModifieFeuille;
use App\Enums\EtatSaisie;
use App\Enums\NiveauControle;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\OperationNote;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Notes\ControleNotes;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

/** Soumet, renvoie, valide, verrouille ou déverrouille une feuille de notes : un droit par étape (F-NOT-007, SEC-004, SEC-005). */
final class ChangerEtatFeuille
{
    use ModifieFeuille;

    private const DROITS = ['notes.soumettre', 'notes.controler', 'notes.valider', 'notes.verrouiller', 'notes.deverrouiller'];

    /** @param  ?string  $motif  obligatoire pour renvoyer, déverrouiller, ou valider malgré des anomalies */
    public function executer(User $auteur, EpreuveClasse $feuille, EtatSaisie $etat, ?string $motif = null): EpreuveClasse
    {
        $compte = $auteur->fresh();

        if (! array_any(self::DROITS, fn (string $droit): bool => Autorisation::peut($compte, $droit, $feuille))) {
            throw new AuthorizationException('Vous n’avez pas ce droit ici.');
        }

        return $this->dansFeuille($feuille, function (EpreuveClasse $actuelle, Examen $examen) use ($auteur, $etat, $motif): EpreuveClasse {
            $avant = $actuelle->statut_saisie;
            // Opération au journal, droit exigé, motif obligatoire.
            [$operation, $permission, $motive] = match ([$avant, $etat]) {
                [EtatSaisie::EnSaisie, EtatSaisie::Soumise] => ['notes.soumettre', 'notes.soumettre', false],
                [EtatSaisie::Soumise, EtatSaisie::EnSaisie] => ['notes.renvoyer', 'notes.controler', true],
                [EtatSaisie::Validee, EtatSaisie::EnSaisie] => ['notes.renvoyer', 'notes.valider', true],
                [EtatSaisie::Soumise, EtatSaisie::Validee] => ['notes.valider', 'notes.valider', false],
                [EtatSaisie::Validee, EtatSaisie::Verrouillee] => ['notes.verrouiller', 'notes.verrouiller', false],
                [EtatSaisie::Verrouillee, EtatSaisie::Validee] => ['notes.deverrouiller', 'notes.deverrouiller', true],
                default => $this->refuser('statut', "Une feuille « {$avant->libelle()} » ne peut pas devenir « {$etat->libelle()} »."),
            };
            Autorisation::exiger($auteur, $permission, $actuelle);

            if ($motive && blank($motif)) {
                $this->refuser('motif', 'Indiquez le motif.');
            }

            $anomalies = ControleNotes::anomalies($actuelle);

            if ($operation === 'notes.valider') {
                $this->controler($auteur, $actuelle, $examen, $anomalies, $motif);
            }

            $this->enregistrer($auteur, $actuelle, ['statut_saisie' => $etat], $operation, $motif);
            OperationNote::query()->create([
                'epreuve_classe_id' => $actuelle->id,
                'user_id' => $auteur->id,
                'operation' => $operation,
                'statut_avant' => $avant,
                'statut_apres' => $etat,
                'motif' => $motif,
                'manquantes' => $anomalies->filter(fn (array $a): bool => $a['type']->estManquante())->count(),
                'effectuee_le' => now(),
            ]);

            return $actuelle;
        });
    }

    /** @param  Collection<int, array<string, mixed>>  $anomalies */
    private function controler(User $auteur, EpreuveClasse $feuille, Examen $examen, Collection $anomalies, ?string $motif): void
    {
        if ($examen->configuration_validee_le === null) {
            $this->refuser('configuration', 'La configuration de l’examen a changé : validez-la d’abord.');
        }

        if (! $auteur->fresh()->hasRole('proviseur') && $feuille->notes()->where('auteur_id', $auteur->id)->exists()) {
            $this->refuser('feuille', 'Vous avez saisi des notes de cette feuille : une autre personne doit la valider.');
        }

        $bloquantes = $anomalies->filter(fn (array $a): bool => $a['type']->niveau() === NiveauControle::Bloquant);

        if ($bloquantes->isNotEmpty()) {
            $this->refuser('anomalies', "Présences à relever ou à corriger avant de valider : {$bloquantes->count()}.");
        }

        // Dérogation autorisée et justifiée (F-NOT-003, RB-NOT-013).
        if ($anomalies->isNotEmpty() && blank($motif)) {
            $this->refuser('motif', "Cette feuille a des anomalies ({$anomalies->count()}) : corrigez-les, ou indiquez pourquoi vous validez quand même.");
        }
    }
}
