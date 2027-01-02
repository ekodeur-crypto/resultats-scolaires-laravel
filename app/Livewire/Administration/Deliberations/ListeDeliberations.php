<?php

namespace App\Livewire\Administration\Deliberations;

use App\Actions\Resultats\CalculerResultats;
use App\Actions\Resultats\GenererClassement;
use App\Actions\Resultats\ValiderResultats;
use App\Enums\PerimetreClassement;
use App\Enums\PorteeCalcul;
use App\Enums\StatutCalcul;
use App\Livewire\Concerns\SourceDeResultats;
use App\Models\ClasseAnnuelle;
use App\Models\Resultat;
use App\Support\Resultats\ControleCalcul;
use App\Support\Resultats\SourceCalcul;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Résultats par classe : calcul, validation, classement, puis délibération de l'année (F-CAL-001 à 008, F-DEL-001). */
#[Title('Résultats et délibérations')]
class ListeDeliberations extends Component
{
    use SourceDeResultats;

    public string $motif = '';

    public ?int $detail = null;

    public function calculer(int $classe, CalculerResultats $calcul): void
    {
        $this->authorize('resultats.calculer');
        $source = $this->sourceChoisie();
        abort_if($source === null, 404);

        $this->executerOperation(fn () => $calcul->executer(auth()->user(), $source, ClasseAnnuelle::query()->findOrFail($classe), $this->motif ?: null));
        $this->detail = $classe;
        session()->flash('statut', 'Résultats calculés. Vérifiez-les, puis validez.');
    }

    public function valider(int $classe, ValiderResultats $validation): void
    {
        $this->authorize('resultats.valider');
        $source = $this->sourceChoisie();
        abort_if($source === null, 404);
        $provisoire = SourceCalcul::de($source)->calculs(ClasseAnnuelle::query()->findOrFail($classe))->where('statut', StatutCalcul::Provisoire)->firstOrFail();

        $this->executerOperation(fn () => $validation->executer(auth()->user(), $provisoire, $this->motif ?: null));
        $this->motif = '';
        session()->flash('statut', 'Résultats validés.');
    }

    public function classer(int $classe, GenererClassement $classement): void
    {
        $this->authorize('resultats.generer_classements');
        $source = $this->sourceChoisie();
        abort_if($source === null, 404);

        $this->executerOperation(fn () => $classement->executer(auth()->user(), $source, PerimetreClassement::Classe, ClasseAnnuelle::query()->findOrFail($classe)));
        session()->flash('statut', 'Classement généré.');
    }

    public function voir(int $classe): void
    {
        $this->authorize('resultats.consulter');
        $this->detail = $classe;
    }

    public function fermerDetail(): void
    {
        $this->detail = null;
    }

    public function render(): View
    {
        $source = $this->sourceChoisie();
        $cible = $source === null ? null : SourceCalcul::de($source);
        $lignes = [];
        $eleves = collect();

        foreach ($cible === null ? [] : $this->classesPermises('deliberations.consulter') as $classe) {
            $provisoire = $cible->calculs($classe)->where('statut', StatutCalcul::Provisoire)->first();
            $officiel = $cible->officiel($classe);
            $calcul = $provisoire ?? $officiel;

            $lignes[] = [
                'id' => $classe->id,
                'libelle' => $classe->libelle,
                'etat' => match (true) {
                    $calcul === null => 'Non calculés',
                    ControleCalcul::perime($calcul) => 'À recalculer',
                    $provisoire !== null => 'Provisoires',
                    default => 'Validés',
                },
                'eleves' => $calcul?->resultats()->count(),
                'provisoire' => $provisoire !== null,
                'calcule' => $calcul !== null,
                'officiel' => $officiel !== null,
            ];

            if ($this->detail === $classe->id && $calcul !== null && auth()->user()->can('resultats.consulter')) {
                $eleves = Resultat::query()->where('calcul_id', $calcul->id)->with('inscription.eleve')->get()
                    ->sortBy(fn (Resultat $r): string => $r->inscription->eleve->nomComplet())
                    ->map(fn (Resultat $r): array => [
                        'nom' => $r->inscription->eleve->nomComplet(),
                        'moyenne' => self::moyenne($r->moyenne_officielle),
                        'etat' => $r->etat->libelle(),
                    ]);
            }
        }

        return view('livewire.administration.deliberations.liste-deliberations', [
            'sources' => $this->sources(),
            'lignes' => $lignes,
            'eleves' => $eleves,
            'annuel' => $cible?->portee === PorteeCalcul::Annee,
        ]);
    }
}
