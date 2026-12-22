<?php

namespace App\Livewire\Administration\Eleves;

use App\Support\DonneesDemoEtablissement;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Association parent-élève (maquette « Association parent-élève »). MAQUETTE : rien n'est enregistré.
 *
 * Un parent ne voit que les enfants qui lui sont associés : cet écran est la source de ces associations,
 * il demande donc une permission propre (SEC-002) et chaque changement est audité (RB-AUD-002). Retirer
 * une association ne supprime rien : en vrai, on pose une date de fin (règles § 3).
 * Les liens proposés (Père, Mère, Tuteur) sont à confirmer avec les documents (module Parents et tuteurs).
 */
#[Title('Association parent-élève')]
class AssocierEnfants extends Component
{
    #[Locked]
    public string $parent = '';

    /** @var list<array{eleve: string, lien: string}> */
    #[Locked]
    public array $associes = [];

    public string $recherche = '';

    /** Élève choisi dans la liste : le texte tapé ne suffit jamais à associer quelqu'un. */
    #[Locked]
    public ?string $eleveChoisi = null;

    public string $lien = 'pere';

    public function mount(string $parent): void
    {
        abort_if(DonneesDemoEtablissement::parent($parent) === null, 404);

        $this->parent = $parent;
        $this->associes = DonneesDemoEtablissement::associes($parent);
    }

    public function updatedRecherche(): void
    {
        $this->eleveChoisi = null;
        $this->resetValidation('recherche');
    }

    public function choisir(string $eleve): void
    {
        $this->authorize('parents.associer');

        if (array_key_exists($eleve, $this->elevesDisponibles())) {
            $this->eleveChoisi = $eleve;
            $this->reset('recherche');
            $this->resetValidation('recherche');
        }
    }

    public function changerEleve(): void
    {
        $this->eleveChoisi = null;
    }

    public function retirer(string $eleve): void
    {
        $this->authorize('parents.dissocier');

        $this->associes = array_values(array_filter($this->associes, fn (array $a): bool => $a['eleve'] !== $eleve));
    }

    public function enregistrer(): void
    {
        $this->authorize('parents.associer');

        $this->validate(['lien' => ['required', 'in:'.implode(',', array_keys(DonneesDemoEtablissement::liens()))]]);

        if ($this->eleveChoisi !== null) {
            $this->associes[] = ['eleve' => $this->eleveChoisi, 'lien' => $this->lien];
            $this->reset('eleveChoisi', 'lien');
        } elseif (trim($this->recherche) !== '') {
            $this->addError('recherche', 'Choisissez un élève dans la liste.');

            return;
        }

        // TODO lot 3 : Action AssocierParentEleve (transaction, audit) ; élèves lus dans le périmètre (SEC-003).
        session()->flash('statut', 'Associations enregistrées (maquette : rien n’est enregistré).');
    }

    /**
     * Élèves que l'on peut encore associer à ce parent.
     *
     * @return array<string, array{nom: string, matricule: string, classe: string}>
     */
    private function elevesDisponibles(): array
    {
        return array_diff_key(DonneesDemoEtablissement::elevesAssociables(), array_flip(array_column($this->associes, 'eleve')));
    }

    /**
     * Tous les élèves dont le nom ou le matricule contient chaque mot tapé, sans tenir compte des accents.
     *
     * @return array<string, array{nom: string, matricule: string, classe: string}>
     */
    private function rechercher(): array
    {
        $mots = Str::of($this->recherche)->ascii()->lower()->squish()->explode(' ')->filter()->all();

        if ($mots === []) {
            return [];
        }

        return array_filter($this->elevesDisponibles(), fn (array $eleve): bool => Str::containsAll(
            Str::lower(Str::ascii($eleve['nom'].' '.$eleve['matricule'])),
            $mots,
        ));
    }

    public function render(): View
    {
        $eleves = DonneesDemoEtablissement::elevesAssociables();
        $liens = DonneesDemoEtablissement::liens();

        return view('livewire.administration.eleves.associer-enfants', [
            'fiche' => DonneesDemoEtablissement::parent($this->parent),
            'lignes' => array_map(fn (array $a): array => [
                'eleve' => $a['eleve'],
                'nom' => $eleves[$a['eleve']]['nom'] ?? $a['eleve'],
                'classe' => $eleves[$a['eleve']]['classe'] ?? '—',
                'lien' => $liens[$a['lien']] ?? '—',
            ], $this->associes),
            'liens' => $liens,
            'choisi' => $this->eleveChoisi !== null ? $eleves[$this->eleveChoisi] : null,
            'resultats' => $this->rechercher(),
        ]);
    }
}
