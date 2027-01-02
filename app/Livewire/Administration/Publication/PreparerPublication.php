<?php

namespace App\Livewire\Administration\Publication;

use App\Actions\Publication\PreparerPublication as ControlerPublication;
use App\Actions\Publication\PublierResultats;
use App\Livewire\Concerns\SourceDeResultats;
use App\Models\AnneeScolaire;
use App\Support\Publication\ControlePublication;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Préparation et publication des résultats (F-PUB-001, F-PUB-002, F-PUB-005, RB-PUB-001). */
#[Title('Publier les résultats')]
class PreparerPublication extends Component
{
    use SourceDeResultats;

    /** @var list<string> */
    public array $classesChoisies = [];

    public string $quand = 'maintenant';

    public bool $avecRang = true;

    public bool $avecDecision = false;

    public bool $confirmationOuverte = false;

    public function updatedSource(): void
    {
        $this->classesChoisies = [];
        $this->avecDecision = false;
    }

    public function ouvrirConfirmation(): void
    {
        $this->authorize('publications.preparer');
        $this->authorize($this->permissionPublication());

        if ($this->verifier()) {
            $this->confirmationOuverte = true;
        }
    }

    public function annuler(): void
    {
        $this->confirmationOuverte = false;
    }

    public function publier(PublierResultats $publication): void
    {
        $this->authorize($this->permissionPublication());

        // On ferme d'abord : si la vérification échoue, le message ne reste pas caché derrière la boîte.
        $this->confirmationOuverte = false;

        if (! $this->verifier()) {
            return;
        }

        $source = $this->sourceChoisie();
        $classes = array_map(intval(...), $this->classesChoisies);

        $this->executerOperation(fn () => $publication->executer(auth()->user(), $source, $classes, $this->options()));

        $this->classesChoisies = [];
        session()->flash('statut', count($classes).(count($classes) > 1 ? ' classes publiées.' : ' classe publiée.'));
    }

    public function render(): View
    {
        $controles = $this->controles();
        $choisies = $controles->filter(fn (ControlePublication $c): bool => in_array((string) $c->classe->id, $this->classesChoisies, true));

        return view('livewire.administration.publication.preparer-publication', [
            'annee' => $this->anneeDeTravail(),
            'sources' => $this->sources(),
            'controles' => $controles,
            'annuel' => $this->sourceChoisie() instanceof AnneeScolaire,
            'peutPublier' => auth()->user()->can('publications.publier'),
            'nombre' => $choisies->count(),
            'eleves' => $choisies->sum(fn (ControlePublication $c): int => $c->resultats->count()),
            'noms' => $choisies->pluck('classe.libelle')->implode(', '),
            'sansIdentite' => $this->sansIdentite(),
        ]);
    }

    /** Publier tout de suite et programmer sont deux permissions (MP-001 § 3.12). */
    private function permissionPublication(): string
    {
        return $this->quand === 'programmer' ? 'publications.programmer' : 'publications.publier';
    }

    /** @return array{avec_rang: bool, avec_decision: bool} */
    private function options(): array
    {
        return ['avec_rang' => $this->avecRang, 'avec_decision' => $this->avecDecision && $this->sourceChoisie() instanceof AnneeScolaire];
    }

    /** @return Collection<int, ControlePublication> */
    private function controles(): Collection
    {
        $source = $this->sourceChoisie();
        $classes = $this->classesPermises('publications.preparer')->modelKeys();

        if ($source === null || $classes === [] || $this->sansIdentite()) {
            return collect();
        }

        return app(ControlerPublication::class)->executer(auth()->user(), $source, $classes, $this->options());
    }

    /** Contrôle fait avant la confirmation, puis de nouveau à la publication (F-PUB-002). */
    private function verifier(): bool
    {
        if ($this->quand !== 'maintenant') {
            $this->signalerErreur('La publication programmée n’est pas encore disponible.');

            return false;
        }

        // Une propriété publique vient du navigateur : on ne garde que les classes réellement prêtes (RB-PUB-001).
        $pretes = $this->controles()->filter(fn (ControlePublication $c): bool => $c->bloquants === [])->map(fn (ControlePublication $c): string => (string) $c->classe->id)->all();
        $this->classesChoisies = array_values(array_intersect($this->classesChoisies, $pretes));

        $this->validate(['classesChoisies' => ['required', 'array', 'min:1']], ['classesChoisies.required' => 'Choisissez au moins une classe prête à publier.']);

        return true;
    }
}
