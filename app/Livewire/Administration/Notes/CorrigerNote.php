<?php

namespace App\Livewire\Administration\Notes;

use App\Actions\Notes\CorrigerNote as Operation;
use App\Actions\Publication\TraiterCorrection;
use App\Enums\EtatSaisie;
use App\Enums\StatutDemandeCorrection;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\DemandeCorrection;
use App\Models\ParticipationEpreuve;
use App\Rules\NoteSurBareme;
use App\Support\Autorisation\Autorisation;
use App\Support\Publication\NotePubliee;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Correction d'une note verrouillée, non publiée, et réponse aux demandes faites après publication (F-NOT-008, RB-NOT-010, RB-PUB-007, REC-023, SEC-003). */
#[Title('Corriger une note verrouillée')]
class CorrigerNote extends Component
{
    use AnneeDeTravail;

    public string $presence = '';

    public string $nouvelleValeur = '';

    public string $motif = '';

    #[Locked]
    public ?int $demandeChoisie = null;

    #[Locked]
    public bool $accepter = false;

    public string $motifRefus = '';

    public function enregistrer(Operation $correction): void
    {
        $this->authorize('notes.corriger');

        $ligne = $this->ligne();
        $bareme = (int) $ligne->epreuveClasse->epreuve->note_maximale;

        $this->validate([
            'presence' => ['required', 'integer'],
            'nouvelleValeur' => ['required', new NoteSurBareme($bareme)],
            'motif' => ['required', 'string', 'min:3'],
        ], [
            'nouvelleValeur.required' => 'Indiquez la nouvelle valeur.',
            'motif.required' => 'Le motif est obligatoire pour corriger une note verrouillée.',
            'motif.min' => 'Expliquez pourquoi cette note doit être corrigée.',
        ]);

        $this->executerOperation(fn () => $correction->executer(auth()->user(), $ligne, $this->nouvelleValeur, $this->motif));

        session()->flash('statut', 'Correction enregistrée.');
        $this->reset('nouvelleValeur', 'motif');
    }

    public function ouvrirReponse(int $id, bool $accepter): void
    {
        $this->authorize('notes.corriger');
        $this->demandeChoisie = $this->demandes()->findOrFail($id)->id;
        $this->accepter = $accepter;
        $this->motifRefus = '';
        $this->resetValidation();
    }

    public function fermerReponse(): void
    {
        $this->reset('demandeChoisie', 'accepter', 'motifRefus');
        $this->resetValidation();
    }

    /** Répond à une demande faite après publication. Acceptée, il reste à recalculer, valider et publier (RB-PUB-007, RB-PUB-008). */
    public function repondre(TraiterCorrection $traitement): void
    {
        $this->authorize('notes.corriger');
        $demande = $this->demandes()->findOrFail((int) $this->demandeChoisie);

        if (! $this->accepter) {
            $this->validate(['motifRefus' => ['required', 'string', 'min:3']], [
                'motifRefus.required' => 'Indiquez le motif du refus.',
                'motifRefus.min' => 'Expliquez pourquoi la demande est refusée.',
            ]);
        }

        $accepter = $this->accepter;
        $motif = $accepter ? null : $this->motifRefus;
        // On ferme d'abord : un refus de l'opération ne doit pas rester caché derrière la boîte.
        $this->fermerReponse();
        $this->executerOperation(fn () => $traitement->executer(auth()->user(), $demande, $accepter, $motif));

        session()->flash('statut', $accepter
            ? 'Note corrigée. Recalculez les résultats, validez-les, puis publiez-les de nouveau.'
            : 'Demande refusée. La note ne change pas.');
    }

    public function render(): View
    {
        $choix = $this->choix();
        $ligne = $this->presence !== '' && isset($choix[(int) $this->presence]) ? $this->ligne() : null;

        return view('livewire.administration.notes.corriger-note', [
            'choix' => $choix,
            'valeurActuelle' => $ligne?->note?->valeur !== null ? str_replace('.', ',', (string) $ligne->note->valeur) : '—',
            'bareme' => $ligne?->epreuveClasse->epreuve->note_maximale,
            'annee' => $this->anneeDeTravail()?->intitule,
            'demandes' => $this->demandes()->with([
                'demandeur', 'presence.participation.inscription.eleve', 'presence.epreuveClasse.classeAnnuelle', 'presence.epreuveClasse.matiere',
            ])->orderBy('demandee_le')->get(),
        ]);
    }

    /** @return Builder<DemandeCorrection> demandes sans réponse, dans le périmètre du compte (SEC-003) */
    private function demandes(): Builder
    {
        $presences = Autorisation::limiter(ParticipationEpreuve::query(), auth()->user(), 'notes.corriger')
            ->whereHas('epreuveClasse.examen', fn ($q) => $q->where('annee_scolaire_id', $this->anneeDeTravail()?->id));

        return DemandeCorrection::query()->where('statut', StatutDemandeCorrection::Ouverte)
            ->whereIn('participation_epreuve_id', $presences->select('id'));
    }

    /** @return array<int, string> */
    private function choix(): array
    {
        $annee = $this->anneeDeTravail();

        if ($annee === null) {
            return [];
        }

        return Autorisation::limiter(ParticipationEpreuve::query(), auth()->user(), 'notes.corriger')
            ->whereHas('epreuveClasse', fn ($q) => $q->where('statut_saisie', EtatSaisie::Verrouillee)->where('active', true))
            ->whereHas('epreuveClasse.examen', fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->whereHas('note', fn ($q) => $q->whereNotNull('valeur'))
            ->with(['note', 'participation.inscription.eleve', 'epreuveClasse.classeAnnuelle', 'epreuveClasse.matiere', 'epreuveClasse.epreuve'])
            ->get()
            ->reject(fn (ParticipationEpreuve $l): bool => NotePubliee::existe($l))
            ->mapWithKeys(fn (ParticipationEpreuve $l): array => [
                $l->id => $l->participation->inscription->eleve->nomComplet().' · '.$l->epreuveClasse->classeAnnuelle->libelle.' · '.$l->epreuveClasse->matiere->libelle,
            ])->all();
    }

    private function ligne(): ParticipationEpreuve
    {
        return Autorisation::limiter(ParticipationEpreuve::query(), auth()->user(), 'notes.corriger')
            ->with(['note', 'epreuveClasse.epreuve', 'epreuveClasse.examen', 'participation.inscription'])
            ->findOrFail((int) $this->presence);
    }
}
