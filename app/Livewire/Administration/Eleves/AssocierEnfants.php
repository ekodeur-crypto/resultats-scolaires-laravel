<?php

namespace App\Livewire\Administration\Eleves;

use App\Support\DonneesDemoEtablissement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Association parent-élève (maquette « Association parent-élève »). MAQUETTE : rien n'est enregistré.
 *
 * Un parent ne voit que les enfants qui lui sont associés : cette écran est la source de ces associations,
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

    public string $lien = 'pere';

    public function mount(string $parent): void
    {
        abort_if(DonneesDemoEtablissement::parent($parent) === null, 404);

        $this->parent = $parent;
        $this->associes = DonneesDemoEtablissement::associes($parent);
    }

    public function retirer(string $eleve): void
    {
        $this->associes = array_values(array_filter($this->associes, fn (array $a): bool => $a['eleve'] !== $eleve));
    }

    public function enregistrer(): void
    {
        $this->validate(['lien' => ['required', 'in:'.implode(',', array_keys(DonneesDemoEtablissement::liens()))]]);

        if (trim($this->recherche) !== '') {
            $slug = $this->trouverEleve(trim($this->recherche));

            if ($slug === null) {
                $this->addError('recherche', 'Aucun élève ne correspond à cette recherche.');

                return;
            }

            if (in_array($slug, array_column($this->associes, 'eleve'), true)) {
                $this->addError('recherche', 'Cet élève est déjà associé à ce parent.');

                return;
            }

            $this->associes[] = ['eleve' => $slug, 'lien' => $this->lien];
            $this->reset('recherche');
        }

        // TODO lot 3 : Action AssocierParentEleve (transaction, audit).
        session()->flash('statut', 'Associations enregistrées (maquette : rien n’est enregistré).');
    }

    private function trouverEleve(string $terme): ?string
    {
        foreach (DonneesDemoEtablissement::elevesAssociables() as $slug => $eleve) {
            if ($eleve['matricule'] === $terme || mb_stripos($eleve['nom'], $terme) !== false) {
                return $slug;
            }
        }

        return null;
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
        ]);
    }
}
