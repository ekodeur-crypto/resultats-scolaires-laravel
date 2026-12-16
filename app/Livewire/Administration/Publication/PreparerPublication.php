<?php

namespace App\Livewire\Administration\Publication;

use App\Support\DonneesDemo;
use Illuminate\Support\Arr;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Préparation et publication des résultats (F-PUB-001, F-PUB-002, F-PUB-005, RB-PUB-001).
 * MAQUETTE : données de démonstration, la publication n'est pas encore exécutée.
 *
 * À faire au lot 9 : $this->authorize() dans publier() et ouvrirConfirmation() (SEC-002),
 * une Action pour publier, notifier et écrire dans le journal d'audit (F-AUD-005).
 */
#[Title('Publier les résultats')]
class PreparerPublication extends Component
{
    /** @var list<string> */
    public array $classesChoisies = [];

    public string $quand = 'maintenant';

    public ?string $dateProgrammee = null;

    public bool $prevenir = true;

    public bool $confirmationOuverte = false;

    public function mount(): void
    {
        $this->classesChoisies = $this->slugsPrets();
    }

    public function ouvrirConfirmation(): void
    {
        $this->nettoyerSelection();

        if ($this->classesChoisies === []) {
            return;
        }

        $this->confirmationOuverte = true;
    }

    public function annuler(): void
    {
        $this->confirmationOuverte = false;
    }

    public function publier(): void
    {
        $this->nettoyerSelection();

        $this->validate([
            'classesChoisies' => ['required', 'array', 'min:1'],
            'quand' => ['required', 'in:maintenant,programmer'],
            'dateProgrammee' => ['nullable', 'required_if:quand,programmer', 'date', 'after:now'],
        ], [
            'classesChoisies.required' => 'Choisissez au moins une classe à publier.',
            'dateProgrammee.required_if' => 'Indiquez la date et l’heure de publication.',
            'dateProgrammee.after' => 'La date de publication doit être dans le futur.',
        ]);

        // TODO lot 9 : Action PublierResultats (transaction, notifications, audit).
        session()->flash('statut', count($this->classesChoisies).' classe(s) publiée(s) (maquette : rien n’est enregistré).');
        $this->confirmationOuverte = false;
    }

    public function render(): View
    {
        $classes = DonneesDemo::classes();
        $choisies = array_values(array_filter($classes, fn (array $c): bool => in_array($c['slug'], $this->classesChoisies, true)));

        return view('livewire.administration.publication.preparer-publication', [
            'examen' => DonneesDemo::contexte()['examen'],
            'classes' => $classes,
            'nombre' => count($choisies),
            'eleves' => array_sum(array_column($choisies, 'eleves')),
            'noms' => Arr::join(array_column($choisies, 'nom'), ', ', ' et '),
        ]);
    }

    /** Une propriété publique vient du navigateur : on ne garde que les classes réellement prêtes (RB-PUB-001). */
    private function nettoyerSelection(): void
    {
        $this->classesChoisies = array_values(array_intersect($this->classesChoisies, $this->slugsPrets()));
    }

    /** @return list<string> */
    private function slugsPrets(): array
    {
        return array_column(array_filter(DonneesDemo::classes(), fn (array $c): bool => $c['prete']), 'slug');
    }
}
