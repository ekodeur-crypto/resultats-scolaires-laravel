<?php

namespace App\Livewire\Administration\Annees;

use App\Actions\Deliberations\PreparerInscriptions;
use App\Actions\Eleves\ChangerStatutInscription;
use App\Actions\Eleves\ModifierInscription;
use App\Enums\EffetDecision;
use App\Enums\StatutDecision;
use App\Enums\StatutInscription;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Deliberation;
use App\Models\Inscription;
use App\Support\Autorisation\Autorisation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Passage vers l'année suivante à partir des décisions validées (F-DEL-006, RB-DEL-008). */
#[Title('Promotions')]
class Promotions extends Component
{
    use AnneeDeTravail;

    /** @var array<int, string> inscription => classe choisie */
    public array $choix = [];

    public function preparer(int $id, PreparerInscriptions $preparation): void
    {
        $this->authorize('eleves.creer');
        $deliberation = $this->deliberations()->firstWhere('id', $id) ?? abort(404);
        $nombre = 0;
        $this->executerOperation(function () use ($preparation, $deliberation, &$nombre): void {
            $nombre = $preparation->executer(auth()->user(), $deliberation)->count();
        });
        session()->flash('statut', "Inscriptions préparées : {$nombre}.");
    }

    public function affecter(int $id, ModifierInscription $modification): void
    {
        $this->authorize('eleves.creer');
        $inscription = $this->inscription($id);
        $classe = ClasseAnnuelle::query()->find((int) ($this->choix[$id] ?? 0));

        if ($classe === null) {
            $this->addError('general', 'Choisissez une classe.');

            return;
        }

        $this->executerOperation(fn () => $modification->executer(auth()->user(), $inscription, $classe, [
            'date_effet' => $inscription->date_effet->format('Y-m-d'),
        ]));
        session()->flash('statut', 'Classe affectée.');
    }

    public function avancer(int $id, ChangerStatutInscription $changement): void
    {
        $this->authorize('inscriptions.consulter');
        $inscription = $this->inscription($id);
        $suivant = $inscription->statut === StatutInscription::EnPreparation
            ? StatutInscription::EnAttenteValidation
            : StatutInscription::Validee;
        $this->executerOperation(fn () => $changement->executer(auth()->user(), $inscription, $suivant));
        session()->flash('statut', 'Inscription : '.$suivant->libelle().'.');
    }

    private function inscription(int $id): Inscription
    {
        return Autorisation::limiter(Inscription::query(), auth()->user(), 'inscriptions.consulter')->findOrFail($id);
    }

    /** L'année qui a délibéré en dernier : elle reste celle d'où l'on part après l'activation de la suivante. */
    private function anneeDeDepart(): ?AnneeScolaire
    {
        return Deliberation::query()->latest('id')->first()?->classeAnnuelle->anneeScolaire ?? $this->anneeDeTravail();
    }

    private function anneeSuivante(?AnneeScolaire $depart): ?AnneeScolaire
    {
        return $depart === null ? null : AnneeScolaire::query()
            ->where('date_debut', '>', $depart->date_fin->toDateString())->orderBy('date_debut')->first();
    }

    /** @return Collection<int, Deliberation> la plus récente de chaque classe */
    private function deliberations(): Collection
    {
        return Deliberation::query()
            ->whereHas('classeAnnuelle', fn ($q) => $q->where('annee_scolaire_id', $this->anneeDeDepart()?->id))
            ->with(['classeAnnuelle', 'decisions.choix'])->orderByDesc('id')->get()->unique('classe_annuelle_id')->values();
    }

    public function render(): View
    {
        $depart = $this->anneeDeDepart();
        $suivante = $this->anneeSuivante($depart);
        $deliberations = $this->deliberations();

        $lignes = $depart === null ? [] : $depart->classesAnnuelles()->orderBy('libelle')
            ->withCount(['inscriptions as eleves' => fn ($q) => $q->where('statut', StatutInscription::Validee)])->get()
            ->map(function (ClasseAnnuelle $classe) use ($deliberations): array {
                $deliberation = $deliberations->firstWhere('classe_annuelle_id', $classe->id);
                $valides = $deliberation?->decisions->where('statut', StatutDecision::Validee) ?? collect();
                $compter = fn (EffetDecision ...$effets): int => $valides->filter(fn ($d) => in_array($d->choix?->effet, $effets, true))->count();

                return [
                    'classe' => $classe->libelle,
                    'eleves' => $classe->eleves,
                    'deliberation' => $valides->isEmpty() ? null : $deliberation->id,
                    'admis' => $compter(EffetDecision::NiveauSuivant, EffetDecision::Orientation),
                    'redoublants' => $compter(EffetDecision::MemeNiveau),
                    'autres' => $compter(EffetDecision::Attente, EffetDecision::Depart),
                ];
            })->all();

        $preparees = $suivante === null ? collect() : Autorisation::limiter(Inscription::query(), auth()->user(), 'inscriptions.consulter')
            ->where('annee_scolaire_id', $suivante->id)->whereNotNull('decision_id')
            ->whereIn('statut', [StatutInscription::EnPreparation, StatutInscription::EnAttenteValidation])
            ->with(['eleve', 'classeAnnuelle', 'decision'])->orderBy('id')->get();

        // Chaque liste déroulante doit trouver sa clé dès l'affichage.
        foreach ($preparees as $inscription) {
            $this->choix[$inscription->id] ??= '';
        }

        $classes = $suivante === null ? collect() : $suivante->classesAnnuelles()->orderBy('libelle')->get();
        $options = $preparees->mapWithKeys(fn (Inscription $i): array => [$i->id => $classes
            ->where('niveau_id', $i->decision->niveau_vise_id)
            ->when($i->decision->serie_visee_id, fn ($c) => $c->where('serie_id', $i->decision->serie_visee_id))
            ->pluck('libelle', 'id')->all()]);

        return view('livewire.administration.annees.promotions', [
            'depart' => $depart,
            'suivante' => $suivante,
            'lignes' => $lignes,
            'preparees' => $preparees,
            'options' => $options,
        ]);
    }
}
