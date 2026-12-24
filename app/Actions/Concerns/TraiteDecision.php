<?php

namespace App\Actions\Concerns;

use App\Enums\EffetDecision;
use App\Enums\EtapeDecision;
use App\Enums\StatutCalcul;
use App\Enums\StatutDecision;
use App\Models\Decision;
use App\Models\Deliberation;
use App\Models\Niveau;
use App\Models\ParcoursNiveau;
use App\Models\TypeDecision;
use App\Models\User;
use App\Support\Resultats\ControleCalcul;

/** Choix d'une décision pour un élève : motif, niveau visé et historique (F-DEL-005, RB-DEL-005). À appeler dans dansAnnee(). */
trait TraiteDecision
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** Une décision s'appuie sur des résultats validés et à jour (RB-DEL-001). */
    private function exigerResultatsAJour(Deliberation $deliberation): void
    {
        if ($deliberation->calcul->statut !== StatutCalcul::Valide || ControleCalcul::perime($deliberation->calcul)) {
            $this->refuser('calcul', 'Les résultats ont changé : préparez de nouveau la délibération.');
        }
    }

    /** @param  array{type_decision_id?: ?int, niveau_vise_id?: ?int, serie_visee_id?: ?int, motif?: ?string}  $donnees  sans décision : le choix déjà fait, sinon la proposition */
    private function valider(User $auteur, Decision $decision, array $donnees): void
    {
        if ($decision->resultat->calcul_id !== $decision->deliberation->calcul_id) {
            $this->refuser('calcul', 'Cet élève n’est plus dans ces résultats : préparez de nouveau la délibération.');
        }

        if ($decision->statut === StatutDecision::AReexaminer && ! isset($donnees['type_decision_id'])) {
            $this->refuser('decision', 'Un réexamen est demandé : choisissez une décision.');
        }

        $type = $donnees['type_decision_id'] ?? $decision->choix_id ?? $decision->proposition_id
            ?? $this->refuser('decision', 'Aucune règle ne propose de décision : choisissez-la.');
        $this->retenir($auteur, $decision, (int) $type, $donnees, EtapeDecision::Validation, 'deliberations.valider');
    }

    /** @param  array{niveau_vise_id?: ?int, serie_visee_id?: ?int, motif?: ?string}  $donnees */
    private function retenir(User $auteur, Decision $decision, int $typeId, array $donnees, EtapeDecision $etape, string $operation): void
    {
        $type = TypeDecision::query()->where('active', true)->find($typeId) ?? $this->refuser('decision', 'Cette décision n’existe pas ou n’est plus utilisée.');
        $inchangee = $decision->choix_id === $type->id;
        $motif = filled($donnees['motif'] ?? null) ? trim((string) $donnees['motif']) : ($inchangee && $etape !== EtapeDecision::Modification ? $decision->motif : null);

        // Ni la proposition automatique, ni celle d'une personne ne se change sans motif (RB-DEL-005).
        $differe = ($decision->proposition_id ?? $type->id) !== $type->id || ($decision->choix_id ?? $type->id) !== $type->id;

        if ($motif === null && ($differe || $type->justification_obligatoire || $etape === EtapeDecision::Modification)) {
            $this->refuser('motif', 'Indiquez le motif de cette décision.');
        }

        if ($inchangee && ! isset($donnees['niveau_vise_id'])) {
            $donnees = ['niveau_vise_id' => $decision->niveau_vise_id, 'serie_visee_id' => $decision->serie_visee_id];
        }

        [$niveau, $serie] = $this->destination($decision, $type, $donnees['niveau_vise_id'] ?? null, $donnees['serie_visee_id'] ?? null, $etape !== EtapeDecision::Proposition);
        $validee = $etape !== EtapeDecision::Proposition;

        $this->enregistrer($auteur, $decision, [
            'choix_id' => $type->id, 'niveau_vise_id' => $niveau, 'serie_visee_id' => $serie, 'motif' => $motif,
            'statut' => $validee ? StatutDecision::Validee : StatutDecision::Proposee,
            ...($validee ? ['validee_par_id' => $auteur->id, 'validee_le' => now()] : []),
        ], $operation, $motif);
        $decision->operations()->create([
            'type' => $etape, 'type_decision_id' => $type->id, 'niveau_vise_id' => $niveau, 'serie_visee_id' => $serie,
            'motif' => $motif, 'auteur_id' => $auteur->id, 'date' => now(),
        ]);
    }

    /** @return array{?int, ?int} niveau et série de l'année suivante ; vides : aucune inscription à préparer */
    private function destination(Decision $decision, TypeDecision $type, ?int $niveau, ?int $serie, bool $exigee): array
    {
        $classe = $decision->deliberation->classeAnnuelle;

        switch ($type->effet) {
            case EffetDecision::MemeNiveau:
                return [$classe->niveau_id, $classe->serie_id];
            case EffetDecision::Depart:
            case EffetDecision::Attente:
                return [null, null];
            case EffetDecision::Orientation:
                if ($niveau === null) {
                    return $exigee ? $this->refuser('niveau_vise_id', 'Choisissez le niveau d’orientation.') : [null, null];
                }

                $choisi = Niveau::query()->where('actif', true)->find($niveau) ?? $this->refuser('niveau_vise_id', 'Choisissez un niveau de l’école.');

                if ($serie !== null && ! $choisi->series()->whereKey($serie)->exists()) {
                    $this->refuser('serie_visee_id', 'Cette série n’existe pas à ce niveau.');
                }

                return [$choisi->id, $serie];
            case EffetDecision::NiveauSuivant:
                $suites = $decision->deliberation->versionProgression->suites($classe);

                if ($suites->count() === 1 && $niveau === null) {
                    return [$suites->first()->niveau_suivant_id, $suites->first()->serie_suivante_id];
                }

                if ($niveau === null && ! $exigee) {
                    return [null, null];
                }

                if ($suites->isEmpty()) {
                    $this->refuser('parcours', 'Le parcours de l’école n’indique pas la suite de ce niveau.');
                }

                if ($niveau === null || ! $suites->contains(fn (ParcoursNiveau $s): bool => $s->niveau_suivant_id === $niveau && $s->serie_suivante_id === $serie)) {
                    $this->refuser('niveau_vise_id', 'Choisissez une des suites prévues par le parcours de l’école.');
                }

                return [$niveau, $serie];
        }
    }
}
