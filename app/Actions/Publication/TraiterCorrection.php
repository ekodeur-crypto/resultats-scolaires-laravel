<?php

namespace App\Actions\Publication;

use App\Actions\Concerns\CorrigeNote;
use App\Enums\StatutDemandeCorrection;
use App\Models\DemandeCorrection;
use App\Models\User;
use App\Support\Autorisation\Autorisation;

/**
 * Accepte ou refuse une demande de correction (RB-PUB-007). Acceptée, la note change ; il reste à refaire le calcul,
 * à le valider et à publier la nouvelle version (RB-PUB-008).
 */
final class TraiterCorrection
{
    use CorrigeNote;

    public function executer(User $auteur, DemandeCorrection $demande, bool $accepter, ?string $motifRefus = null): DemandeCorrection
    {
        Autorisation::exiger($auteur, 'notes.corriger', $demande->presence->epreuveClasse);

        // Celui qui demande n'accepte pas, sauf le proviseur (décision 0015, U3).
        if ($demande->demandeur_id === $auteur->id && ! $auteur->hasRole('proviseur')) {
            $this->refuser('demande', 'Une autre personne doit répondre à votre demande.');
        }

        return $this->dansAnnee($demande->presence->epreuveClasse->examen->annee_scolaire_id, function () use ($auteur, $demande, $accepter, $motifRefus): DemandeCorrection {
            $actuelle = DemandeCorrection::query()->lockForUpdate()->findOrFail($demande->id);

            if ($actuelle->statut !== StatutDemandeCorrection::Ouverte) {
                $this->refuser('demande', 'Cette demande a déjà reçu une réponse.');
            }

            if (! $accepter && blank($motifRefus)) {
                $this->refuser('motif', 'Indiquez le motif du refus.');
            }

            // La demande portait sur l'ancienne valeur : l'accepter effacerait une correction plus récente (RB-NOT-011).
            if ($accepter && $actuelle->presence->note()->first()?->valeur !== $actuelle->ancienne_valeur) {
                $this->refuser('demande', 'Cette note a changé depuis la demande : refusez-la, puis faites-en une nouvelle si besoin.');
            }

            $correction = $accepter ? $this->corriger($auteur, $actuelle->presence, $actuelle->valeur_proposee, $actuelle->motif) : null;
            $this->enregistrer($auteur, $actuelle, [
                'statut' => $accepter ? StatutDemandeCorrection::Acceptee : StatutDemandeCorrection::Refusee,
                'traitee_par_id' => $auteur->id, 'traitee_le' => now(), 'motif_refus' => $accepter ? null : $motifRefus, 'correction_note_id' => $correction?->id,
            ], $accepter ? 'notes.corriger' : 'notes.refuser_correction', $accepter ? $actuelle->motif : $motifRefus);

            return $actuelle;
        });
    }
}
