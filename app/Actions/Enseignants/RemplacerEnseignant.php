<?php

namespace App\Actions\Enseignants;

use App\Actions\Concerns\AffecteEnseignant;
use App\Enums\NatureRemplacement;
use App\Enums\StatutAffectation;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Enseignant;
use App\Models\Remplacement;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Remplace un enseignant dans une classe et une matière (F-ENS-004, RB-ENS-004, RB-ENS-005, REC-009). L'ancienne
 * affectation reste. Définitif : elle s'arrête la veille. Temporaire : elle continue, et celle du remplaçant a une fin.
 */
final class RemplacerEnseignant
{
    use AffecteEnseignant;

    /** @param  array{nature: string, debut: string, fin?: ?string, motif?: ?string, responsabilites_transferees?: ?string}  $donnees  dates en AAAA-MM-JJ */
    public function executer(User $auteur, Affectation $affectation, Enseignant $remplacant, array $donnees): Remplacement
    {
        Autorisation::exiger($auteur, 'affectations.remplacer', $affectation);

        return $this->dansAnnee($affectation->annee_scolaire_id, function (AnneeScolaire $annee) use ($auteur, $affectation, $remplacant, $donnees): Remplacement {
            $ancienne = Affectation::query()->lockForUpdate()->findOrFail($affectation->id);
            $limite = ($ancienne->fin ?? $annee->date_fin)->toDateString();
            $temporaire = ($donnees['nature'] ?? null) === NatureRemplacement::Temporaire->value;

            $valides = Validator::make($donnees, [
                'nature' => ['required', Rule::enum(NatureRemplacement::class)],
                'debut' => ['required', 'date_format:Y-m-d', ($temporaire ? 'after_or_equal:' : 'after:').$ancienne->debut->toDateString(), 'before_or_equal:'.$limite],
                'fin' => $temporaire ? ['required', 'date_format:Y-m-d', 'after_or_equal:debut', 'before_or_equal:'.$limite] : ['prohibited'],
                'motif' => ['nullable', 'string', 'max:1000'],
                'responsabilites_transferees' => ['nullable', 'string', 'max:1000'],
            ])->validate();

            if ($ancienne->statut === StatutAffectation::Terminee) {
                $this->refuser('affectation', 'Cette affectation est déjà terminée.');
            }

            if ($remplacant->id === $ancienne->enseignant_id) {
                $this->refuser('enseignant', 'Choisissez un autre enseignant.');
            }

            $this->exigerActif($remplacant->id);
            ['debut' => $debut] = $valides;
            $fin = $temporaire ? $valides['fin'] : $ancienne->fin?->toDateString();

            if ($ancienne->remplacements()->where(fn (Builder $q) => $q->whereNull('fin')->orWhereDate('fin', '>=', $debut))
                ->when($fin, fn (Builder $q) => $q->whereDate('debut', '<=', $fin))->exists()) {
                $this->refuser('debut', 'Un remplacement existe déjà à ces dates.');
            }

            $nouvelle = new Affectation([
                'enseignant_id' => $remplacant->id,
                ...$ancienne->only(['annee_scolaire_id', 'classe_annuelle_id', 'matiere_id']),
            ]);
            $this->exigerLibre($nouvelle, $debut, $fin);
            $motif = $valides['motif'] ?? null;
            $this->enregistrer($auteur, $nouvelle, ['debut' => $debut, 'fin' => $fin, 'statut' => StatutAffectation::Active], 'affectations.remplacer', $motif);

            if (! $temporaire) {
                $veille = Carbon::parse($debut)->subDay()->toDateString();
                $this->enregistrer($auteur, $ancienne, [
                    'fin' => $veille,
                    'statut' => $veille < today()->toDateString() ? StatutAffectation::Terminee : StatutAffectation::Active,
                ], 'affectations.remplacer', $motif);
            }

            $remplacement = new Remplacement(['remplacee_id' => $ancienne->id, 'remplacante_id' => $nouvelle->id]);
            $this->enregistrer($auteur, $remplacement, [...$valides, 'fin' => $fin], 'affectations.remplacer', $motif);

            return $remplacement;
        });
    }
}
