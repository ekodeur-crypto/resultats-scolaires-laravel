<?php

namespace App\Livewire\Enseignant\Notes;

use App\Actions\Examens\EnregistrerPresences;
use App\Actions\Notes\ChangerEtatFeuille;
use App\Actions\Notes\SaisirNotes as SaisirNotesOperation;
use App\Enums\EtatSaisie;
use App\Enums\StatutNote;
use App\Livewire\Concerns\AfficheMessages;
use App\Models\EpreuveClasse;
use App\Models\ParticipationEpreuve;
use App\Support\Autorisation\Autorisation;
use App\Support\Notes\ControleNotes;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Saisie d'une feuille de notes : une classe et une épreuve (F-NOT-001 à F-NOT-005). Une note vide reste
 * manquante, jamais zéro (RB-NOT-004). Le paramètre d'URL {classe} est l'identifiant de la feuille.
 */
#[Layout('layouts::enseignant')]
#[Title('Saisie des notes')]
class SaisirNotes extends Component
{
    use AfficheMessages;

    #[Locked]
    public int $feuilleId;

    /** @var array<int, ?string> par participation */
    public array $notes = [];

    /** @var array<int, string> */
    public array $statuts = [];

    /** @var array<int, ?string> */
    public array $justifications = [];

    public bool $confirmationOuverte = false;

    public function mount(string $classe): void
    {
        $this->feuilleId = (int) $classe;
        $this->charger();
    }

    public function enregistrer(SaisirNotesOperation $saisir, EnregistrerPresences $presences): void
    {
        $this->authorize('notes.saisir');
        if ($this->sauvegarder($saisir, $presences)) {
            session()->flash('statut', 'Notes enregistrées.');
        }
    }

    public function updatedStatuts(mixed $valeur, ?string $id): void
    {
        if ($id !== null && ctype_digit($id)) {
            $this->resetValidation(["statuts.{$id}", "justifications.{$id}"]);
        }
    }

    public function ouvrirConfirmation(): void
    {
        $this->authorize('notes.soumettre');
        $this->confirmationOuverte = true;
    }

    public function annuler(): void
    {
        $this->confirmationOuverte = false;
    }

    public function soumettre(SaisirNotesOperation $saisir, EnregistrerPresences $presences, ChangerEtatFeuille $changement): void
    {
        $this->authorize('notes.soumettre');
        $this->confirmationOuverte = false;

        $soumise = false;

        DB::transaction(function () use ($saisir, $presences, $changement, &$soumise): void {
            if (! $this->sauvegarder($saisir, $presences)) {
                return;
            }

            try {
                $changement->executer(auth()->user(), $this->feuille(), EtatSaisie::Soumise);
                $soumise = true;
            } catch (ValidationException $refus) {
                $this->signalerRefus($refus);
            }
        });

        if ($soumise) {
            session()->flash('statut', 'Saisie soumise au contrôle.');
        }
    }

    public function render(): View
    {
        $feuille = $this->feuille()->load(['examen', 'classeAnnuelle', 'matiere', 'epreuve']);
        $lignes = $this->lignes($feuille);

        return view('livewire.enseignant.notes.saisir-notes', [
            'feuille' => $feuille,
            'lignes' => $lignes,
            'corrections' => $this->corrections($lignes),
            'verrou' => $feuille->statut_saisie !== EtatSaisie::EnSaisie,
            'peutRelever' => auth()->user()->can('examens.enregistrer_absences'),
            'optionsStatut' => collect(StatutNote::cases())->mapWithKeys(fn (StatutNote $s) => [$s->value => $s->libelle()])->all(),
        ]);
    }

    private function sauvegarder(SaisirNotesOperation $saisir, EnregistrerPresences $presences): bool
    {
        $this->resetValidation();
        $feuille = $this->feuille();

        if ($feuille->statut_saisie !== EtatSaisie::EnSaisie) {
            $this->signalerErreur('Cette feuille n’est plus en saisie.');

            return false;
        }

        try {
            DB::transaction(function () use ($saisir, $presences, $feuille): void {
                $lignes = $this->lignes($feuille)->keyBy('participation_id');

                if (auth()->user()->can('examens.enregistrer_absences')) {
                    $changes = [];

                    foreach ($lignes as $id => $ligne) {
                        $statut = $this->statuts[$id] ?? '';
                        $justification = $this->justifications[$id] ?? null;

                        if ($statut !== '' && ($statut !== $ligne->statut?->value || $justification !== $ligne->justification)) {
                            $changes[$id] = ['statut' => $statut, 'justification' => $justification];
                        }
                    }

                    if ($changes !== []) {
                        $presences->executer(auth()->user(), $feuille->epreuve, $changes);
                    }
                }

                // Seuls les élèves de la feuille sont repris : le navigateur ne peut pas en ajouter.
                $notes = $lignes->map(fn (ParticipationEpreuve $l, int $id): ?string => $this->notes[$id] ?? null)->all();

                if ($notes !== []) {
                    $saisir->executer(auth()->user(), $feuille, $notes);
                }
            });
        } catch (ValidationException $refus) {
            $erreurs = [];
            foreach ($refus->errors() as $champ => $messages) {
                if (preg_match('/^presences\.(\d+)\.(statut|justification)$/', $champ, $parties)) {
                    $erreurs[$parties[2].'s.'.$parties[1]] = $messages;
                } elseif ($champ === 'notes' || str_starts_with($champ, 'notes.')) {
                    $erreurs[$champ] = $messages;
                } else {
                    $this->signalerRefus($refus);
                }
            }

            throw ValidationException::withMessages($erreurs);
        }

        return true;
    }

    private function charger(): void
    {
        foreach ($this->lignes($this->feuille()) as $ligne) {
            $this->notes[$ligne->participation_id] = $ligne->note?->valeur;
            $this->statuts[$ligne->participation_id] = $ligne->statut?->value ?? '';
            $this->justifications[$ligne->participation_id] = $ligne->justification;
        }
    }

    /**
     * Liens dans l'ordre de la feuille, même quand la validation renvoie les élèves dans un autre ordre.
     *
     * @param  Collection<int, ParticipationEpreuve>  $lignes
     * @return array<string, string>
     */
    private function corrections(Collection $lignes): array
    {
        $erreurs = $this->getErrorBag();
        $liens = [];
        if ($erreurs->isEmpty()) {
            return [];
        }

        foreach ($lignes as $ligne) {
            $id = $ligne->participation_id;
            foreach (['note', 'statut', 'justification'] as $champ) {
                if ($erreurs->has("{$champ}s.{$id}")) {
                    $liens["{$champ}-{$id}"] = $ligne->participation->inscription->eleve->nomComplet();
                }
            }
        }

        return $liens;
    }

    private function feuille(): EpreuveClasse
    {
        return Autorisation::limiter(EpreuveClasse::query(), auth()->user(), 'notes.saisir')->findOrFail($this->feuilleId);
    }

    /** @return Collection<int, ParticipationEpreuve> élèves attendus, par nom */
    private function lignes(EpreuveClasse $feuille): Collection
    {
        return ControleNotes::attendues($feuille->presences())->with(['note', 'participation.inscription.eleve'])->get()
            ->sortBy(fn (ParticipationEpreuve $l): string => $l->participation->inscription->eleve->nom.' '.$l->participation->inscription->eleve->prenoms)
            ->values();
    }
}
