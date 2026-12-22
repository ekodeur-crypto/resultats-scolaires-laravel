<?php

namespace App\Livewire\Administration\Eleves;

use App\Support\DonneesDemoEtablissement;
use App\Support\DonneesDemoExamens;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Création d'un élève : identité et inscription (maquette « Nouvel élève »). MAQUETTE : rien n'est enregistré.
 *
 * Le matricule est généré automatiquement. Un contrôle anti-doublon prévient quand un élève de même nom et
 * de même date de naissance existe déjà ; la règle exacte (blocage ou simple avertissement) est à confirmer
 * dans les documents fonctionnels (voir ETAT.md).
 * À faire au lot 3 : $this->authorize() (SEC-002), Action CreerEleve en transaction, audit (RB-AUD-002).
 */
#[Title('Nouvel élève')]
class CreerEleve extends Component
{
    public string $nom = 'Agbeko';

    public string $prenoms = 'Kofi';

    public string $naissance = '2014-03-14';

    public string $sexe = 'masculin';

    public string $lieu = 'Lomé';

    public string $niveau = '6e';

    public string $classe = '6e-a';

    public string $annee = '2026-2027';

    public function enregistrer(): void
    {
        $this->authorize('eleves.creer');

        $this->validate([
            'nom' => ['required', 'string', 'max:80'],
            'prenoms' => ['required', 'string', 'max:120'],
            'naissance' => ['required', 'date', 'before:today'],
            'sexe' => ['required', 'in:masculin,feminin'],
            'lieu' => ['required', 'string', 'max:120'],
            'niveau' => ['required', 'in:'.implode(',', array_keys(DonneesDemoEtablissement::niveauxChoix()))],
            'classe' => ['required', 'in:'.implode(',', array_keys(DonneesDemoExamens::classes()))],
            'annee' => ['required', 'in:2026-2027'],
        ], [
            'nom.required' => 'Indiquez le nom.',
            'prenoms.required' => 'Indiquez les prénoms.',
            'naissance.required' => 'Indiquez la date de naissance.',
            'naissance.before' => 'La date de naissance doit être passée.',
            'lieu.required' => 'Indiquez le lieu de naissance.',
        ]);

        // TODO lot 3 : Action CreerEleve (matricule généré, transaction, audit).
        session()->flash('statut', 'Élève enregistré (maquette : rien n’est enregistré).');
    }

    public function render(): View
    {
        $doublon = DonneesDemoEtablissement::doublon($this->nom.' '.$this->prenoms, $this->naissance);

        return view('livewire.administration.eleves.creer-eleve', [
            'doublon' => $doublon,
            'dateDoublon' => $doublon ? date('d/m/Y', strtotime($doublon['naissance'])) : null,
            'sexes' => ['masculin' => 'Masculin', 'feminin' => 'Féminin'],
            'niveaux' => DonneesDemoEtablissement::niveauxChoix(),
            'classes' => DonneesDemoExamens::classes(),
            'annees' => ['2026-2027' => '2026-2027'],
        ]);
    }
}
