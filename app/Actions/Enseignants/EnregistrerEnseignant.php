<?php

namespace App\Actions\Enseignants;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\RefuseOperation;
use App\Actions\Concerns\SaisitPersonne;
use App\Enums\StatutEnseignant;
use App\Models\Enseignant;
use App\Models\User;
use App\Rules\NonPris;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Crée ou modifie le dossier d'un enseignant (F-ENS-001). Le désactiver demande de finir d'abord ses affectations. */
final class EnregistrerEnseignant
{
    use EnregistreAvecAudit, RefuseOperation, SaisitPersonne;

    /** @param  array<string, mixed>  $donnees  colonnes de enseignants */
    public function executer(User $auteur, array $donnees, ?Enseignant $enseignant = null): Enseignant
    {
        $operation = $enseignant === null ? 'enseignants.creer' : 'enseignants.modifier';
        Autorisation::exiger($auteur, $operation, $enseignant);
        $dossier = $enseignant === null ? new Enseignant(['statut' => StatutEnseignant::Actif]) : Enseignant::query()->findOrFail($enseignant->id);

        $valides = Validator::make($donnees, [
            ...self::reglesPersonne(),
            'matricule' => ['nullable', 'string', 'max:30', new NonPris($dossier, 'matricule')],
            'situation_administrative' => ['nullable', 'string', 'max:200'],
            'statut' => ['sometimes', Rule::enum(StatutEnseignant::class)],
        ], self::messagesPersonne())->validate();

        if (($valides['statut'] ?? null) === StatutEnseignant::Inactif->value && $dossier->exists
            && $dossier->affectations()->enCoursOuAVenir()->exists()) {
            $this->refuser('statut', 'Terminez ou remplacez d’abord ses affectations.');
        }

        $this->enregistrer($auteur, $dossier, $valides, $operation);

        return $dossier;
    }
}
