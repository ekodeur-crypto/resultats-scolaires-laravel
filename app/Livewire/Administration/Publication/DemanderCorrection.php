<?php

namespace App\Livewire\Administration\Publication;

use App\Actions\Publication\DemanderCorrection as Operation;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\ParticipationEpreuve;
use App\Rules\NoteSurBareme;
use App\Support\Autorisation\Autorisation;
use App\Support\Publication\NotePubliee;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Demande de correction d'une note déjà publiée (RB-PUB-007, SEC-003). */
#[Title('Demande de correction')]
class DemanderCorrection extends Component
{
    use AnneeDeTravail;

    public string $presence = '';

    public string $nouvelleValeur = '';

    public string $motif = '';

    public function envoyer(Operation $demande): void
    {
        $this->authorize('archives.corriger');

        $ligne = $this->ligne();
        $bareme = (int) $ligne->epreuveClasse->epreuve->note_maximale;

        $this->validate([
            'presence' => ['required', 'integer'],
            'nouvelleValeur' => ['required', new NoteSurBareme($bareme)],
            'motif' => ['required', 'string', 'min:3'],
        ], [
            'nouvelleValeur.required' => 'Indiquez la nouvelle valeur.',
            'motif.required' => 'Le motif est obligatoire.',
            'motif.min' => 'Expliquez pourquoi cette note doit être corrigée.',
        ]);

        $this->executerOperation(fn () => $demande->executer(auth()->user(), $ligne, $this->nouvelleValeur, $this->motif));

        session()->flash('statut', 'Demande envoyée.');
        $this->reset('nouvelleValeur', 'motif');
    }

    public function render(): View
    {
        $choix = $this->choix();
        $ligne = $this->presence !== '' && isset($choix[(int) $this->presence]) ? $this->ligne() : null;

        return view('livewire.administration.publication.demander-correction', [
            'choix' => $choix,
            'valeurActuelle' => $ligne?->note?->valeur !== null ? str_replace('.', ',', (string) $ligne->note->valeur) : '—',
            'bareme' => $ligne?->epreuveClasse->epreuve->note_maximale,
            'annee' => $this->anneeDeTravail()?->intitule,
            'etapes' => [
                'Demande avec motif',
                'Examen par l’administration',
                'Recalcul et nouvelle version des documents',
                'Élèves et parents prévenus',
            ],
        ]);
    }

    /** @return array<int, string> */
    private function choix(): array
    {
        $annee = $this->anneeDeTravail();

        if ($annee === null) {
            return [];
        }

        return Autorisation::limiter(ParticipationEpreuve::query(), auth()->user(), 'archives.corriger')
            ->whereHas('epreuveClasse.examen', fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->whereHas('note', fn ($q) => $q->whereNotNull('valeur'))
            ->with(['note', 'participation.inscription.eleve', 'epreuveClasse.classeAnnuelle', 'epreuveClasse.matiere', 'epreuveClasse.epreuve'])
            ->get()
            ->filter(fn (ParticipationEpreuve $l): bool => NotePubliee::existe($l))
            ->mapWithKeys(fn (ParticipationEpreuve $l): array => [
                $l->id => $l->participation->inscription->eleve->nomComplet().' · '.$l->epreuveClasse->matiere->libelle,
            ])->all();
    }

    private function ligne(): ParticipationEpreuve
    {
        return Autorisation::limiter(ParticipationEpreuve::query(), auth()->user(), 'archives.corriger')
            ->with(['note', 'epreuveClasse.epreuve', 'epreuveClasse.examen', 'participation.inscription'])
            ->findOrFail((int) $this->presence);
    }
}
