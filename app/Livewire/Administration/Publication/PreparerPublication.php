<?php

namespace App\Livewire\Administration\Publication;

use App\Support\DonneesDemo;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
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
        $this->authorize('publications.preparer');
        $this->authorize($this->permissionPublication());

        $this->verifier();
        $this->confirmationOuverte = true;
    }

    public function annuler(): void
    {
        $this->confirmationOuverte = false;
    }

    public function publier(): void
    {
        $this->authorize($this->permissionPublication());

        // On ferme d'abord : si la vérification échoue, le message ne reste pas caché derrière la boîte.
        $this->confirmationOuverte = false;
        $this->verifier();

        // TODO lot 9 : Action PublierResultats (transaction, notifications, audit).
        $nombre = count($this->classesChoisies);
        session()->flash('statut', $nombre.($nombre > 1 ? ' classes publiées' : ' classe publiée').' (maquette : rien n’est enregistré).');
    }

    public function render(): View
    {
        $classes = DonneesDemo::classes();
        $choisies = array_values(array_filter($classes, fn (array $c): bool => in_array($c['slug'], $this->classesChoisies, true)));

        return view('livewire.administration.publication.preparer-publication', [
            'peutPublier' => auth()->user()->can($this->permissionPublication()),
            'examen' => DonneesDemo::contexte()['examen'],
            'classes' => $classes,
            'nombre' => count($choisies),
            'eleves' => array_sum(array_column($choisies, 'eleves')),
            'noms' => Arr::join(array_column($choisies, 'nom'), ', ', ' et '),
        ]);
    }

    /** Publier tout de suite et programmer sont deux permissions (MP-001 § 3.12). */
    private function permissionPublication(): string
    {
        return $this->quand === 'programmer' ? 'publications.programmer' : 'publications.publier';
    }

    /** Contrôle fait avant la confirmation, puis de nouveau à la publication (F-PUB-002). */
    private function verifier(): void
    {
        $this->nettoyerSelection();

        $this->validate([
            'classesChoisies' => ['required', 'array', 'min:1'],
            'quand' => ['required', 'in:maintenant,programmer'],
            'dateProgrammee' => ['exclude_unless:quand,programmer', 'required', 'date', 'after:now'],
        ], [
            'classesChoisies.required' => 'Choisissez au moins une classe à publier.',
            'dateProgrammee.required' => 'Indiquez la date et l’heure de publication.',
            'dateProgrammee.after' => 'La date de publication doit être dans le futur.',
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
