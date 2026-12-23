<?php

namespace App\Actions\Notes;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\StatutInscription;
use App\Models\Affectation;
use App\Models\Appreciation;
use App\Models\ClasseAnnuelle;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\MatiereEnseignee;
use App\Models\Periode;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Pedagogie\ProgrammeClasse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;

/** Écrit l'appréciation d'un élève pour un trimestre, dans une matière ou générale. Les anciens textes sont au journal (F-NOT-005, RB-NOT-012). */
final class EnregistrerAppreciation
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  ?Matiere  $matiere  null : appréciation générale */
    public function executer(User $auteur, Inscription $inscription, Periode $periode, ?Matiere $matiere, string $texte): Appreciation
    {
        $this->exigerDroit($auteur->fresh(), $inscription->fresh()->classeAnnuelle, $matiere);
        Validator::make(['texte' => $texte], ['texte' => ['required', 'string', 'max:255']])->validate();

        return $this->dansAnnee($inscription->annee_scolaire_id, function () use ($auteur, $inscription, $periode, $matiere, $texte): Appreciation {
            $actuelle = Inscription::query()->lockForUpdate()->findOrFail($inscription->id);

            if ($actuelle->statut !== StatutInscription::Validee) {
                $this->refuser('eleve', 'L’inscription de cet élève n’est pas validée.');
            }

            if ($periode->annee_scolaire_id !== $actuelle->annee_scolaire_id || $periode->date_debut->isAfter(today())) {
                $this->refuser('periode', 'Choisissez un trimestre commencé de cette année.');
            }

            if ($matiere !== null && ! ProgrammeClasse::matieres($actuelle->classeAnnuelle)->contains(fn (MatiereEnseignee $m): bool => $m->matiere_id === $matiere->id)) {
                $this->refuser('matiere', 'Cette matière n’est pas enseignée dans cette classe.');
            }

            $cle = ['inscription_id' => $actuelle->id, 'periode_id' => $periode->id, 'matiere_id' => $matiere?->id];
            $appreciation = Appreciation::query()->where($cle)->first()
                ?? new Appreciation([...$cle, 'annee_scolaire_id' => $actuelle->annee_scolaire_id]);

            if ($appreciation->texte !== trim($texte)) {
                $this->enregistrer($auteur, $appreciation, ['texte' => $texte, 'auteur_id' => $auteur->id], 'notes.apprecier');
            }

            return $appreciation;
        });
    }

    /**
     * MP-001 n'a pas de droit « appréciations » : celle d'une matière suit la saisie des notes, la générale revient au
     * titulaire de la classe et au proviseur (décision 0011, N5).
     *
     * @throws AuthorizationException
     */
    private function exigerDroit(User $auteur, ClasseAnnuelle $classe, ?Matiere $matiere): void
    {
        $permis = $auteur->estActif() && ($auteur->hasRole('proviseur') || ($matiere === null
            ? $classe->titulaire?->user_id === $auteur->id
            : Autorisation::limiter(Affectation::query()->where(['classe_annuelle_id' => $classe->id, 'matiere_id' => $matiere->id]), $auteur, 'notes.saisir')->exists()));

        if (! $permis) {
            throw new AuthorizationException('Vous n’avez pas ce droit pour cet élève.');
        }
    }
}
