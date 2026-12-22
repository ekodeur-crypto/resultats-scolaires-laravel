<?php

namespace App\Actions\Eleves;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\RefuseOperation;
use App\Actions\Concerns\SaisitPersonne;
use App\Enums\Sexe;
use App\Models\Eleve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Eleves\RechercheDoublons;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Crée ou modifie le dossier permanent d'un élève (F-ELE-001, F-ELE-002, RB-ELE-001, RB-ELE-002, REC-005). */
final class EnregistrerEleve
{
    use EnregistreAvecAudit, RefuseOperation, SaisitPersonne;

    /**
     * @param  array<string, mixed>  $donnees  colonnes de eleves, sans le matricule : il est attribué ici et ne change plus
     * @param  list<int>  $doublonsVerifies  dossiers ressemblants que l'auteur a vus et déclare différents
     */
    public function executer(User $auteur, array $donnees, ?Eleve $eleve = null, array $doublonsVerifies = []): Eleve
    {
        $operation = $eleve === null ? 'eleves.creer' : 'eleves.modifier';
        Autorisation::exiger($auteur, $operation, $eleve);

        $valides = Validator::make($donnees, [
            ...self::reglesPersonne(),
            'date_naissance' => ['required', 'date_format:Y-m-d', 'before:today'],
            'lieu_naissance' => ['nullable', 'string', 'max:120'],
            'sexe' => ['required', Rule::enum(Sexe::class)],
            'identifiant_administratif' => ['nullable', 'string', 'max:60'],
            'ancien_identifiant' => ['nullable', 'string', 'max:60'],
        ], self::messagesPersonne())->validate();

        $doublons = RechercheDoublons::pour($valides, $eleve)->whereNotIn('id', $doublonsVerifies);

        if ($doublons->isNotEmpty()) {
            $this->refuser('doublons', 'Dossiers ressemblants à vérifier : '.$doublons
                ->map(fn (Eleve $e): string => "{$e->nomComplet()} ({$e->matricule})")->implode(', ').'.');
        }

        if ($eleve !== null) {
            $actuel = Eleve::query()->findOrFail($eleve->id);
            $this->enregistrer($auteur, $actuel, $valides, $operation);

            return $actuel;
        }

        // Deux créations au même moment peuvent viser le même numéro : la base refuse la seconde, qui prend le suivant.
        return retry(5, function () use ($auteur, $valides, $operation): Eleve {
            $nouveau = new Eleve(['matricule' => self::prochainMatricule()]);
            $this->enregistrer($auteur, $nouveau, $valides, $operation);

            return $nouveau;
        }, when: fn ($erreur): bool => $erreur instanceof UniqueConstraintViolationException);
    }

    /** Année et numéro : 2026-00042 (MCD Q7). */
    private static function prochainMatricule(): string
    {
        $annee = now()->format('Y');
        $dernier = Eleve::query()->where('matricule', 'like', "{$annee}-_____")->max('matricule');

        return sprintf('%s-%05d', $annee, 1 + (int) substr((string) $dernier, 5));
    }
}
