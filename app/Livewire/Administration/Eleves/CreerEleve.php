<?php

namespace App\Livewire\Administration\Eleves;

use App\Actions\Eleves\EnregistrerEleve;
use App\Actions\Eleves\PreparerInscription;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\Niveau;
use App\Support\Eleves\RechercheDoublons;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
  * Création d'un élève et préparation de son inscription (F-ELE-001 à 003). Le matricule est attribué par
 * l'opération. Les dossiers ressemblants doivent être vérifiés avant d'enregistrer (RB-ELE-002).his->authorize() (SEC-002), Action CreerEleve en transaction, audit (RB-AUD-002).
 */
#[Title('Nouvel élève')]
class CreerEleve extends Component
{
    use AnneeDeTravail;

    public string $nom = '';

    public string $prenoms = '';

    public string $naissance = '';

    public string $sexe = 'M';

    public string $lieu = '';

    public string $niveau = '';

    public string $classe = '';

    public bool $different = false;

    public function updatedNiveau(): void
    {
        $this->classe = '';
    }

    public function updated(string $propriete): void
    {
        if (in_array($propriete, ['nom', 'prenoms', 'naissance'], true)) {
            $this->different = false;
        }
    }

    public function enregistrer(EnregistrerEleve $dossiers, PreparerInscription $inscriptions): void
    {
        $this->authorize('eleves.creer');

        $this->validate([
            'nom' => ['required', 'string', 'max:120'],
            'prenoms' => ['required', 'string', 'max:120'],
            'naissance' => ['required', 'date_format:Y-m-d', 'before:today'],
            'sexe' => ['required', 'in:M,F'],
            'lieu' => ['nullable', 'string', 'max:120'],
            'niveau' => ['required', 'in:'.implode(',', array_keys($this->niveaux()))],
            'classe' => ['required', 'in:'.implode(',', array_keys($this->classes()))],
        ], [
            'nom.required' => 'Indiquez le nom.',
            'prenoms.required' => 'Indiquez les prénoms.',
            'naissance.required' => 'Indiquez la date de naissance.',
            'naissance.before' => 'La date de naissance doit être passée.',
        ]);

        $classe = ClasseAnnuelle::query()->findOrFail((int) $this->classe);
        $verifies = $this->different ? $this->doublons()->modelKeys() : [];

        $this->executerOperation(fn () => DB::transaction(function () use ($dossiers, $inscriptions, $classe, $verifies): void {
            $eleve = $dossiers->executer(auth()->user(), [
                'nom' => $this->nom,
                'prenoms' => $this->prenoms,
                'date_naissance' => $this->naissance,
                'lieu_naissance' => $this->lieu ?: null,
                'sexe' => $this->sexe,
            ], doublonsVerifies: $verifies);

            $inscriptions->executer(auth()->user(), $eleve, $classe);
        }));

        $this->reset();
        session()->flash('statut', 'Élève enregistré. Son inscription est à soumettre puis à valider.');
    }

    public function render(): View
    {
            return view('livewire.administration.eleves.creer-eleve', [
            'doublons' => $this->doublons(),
            'sexes' => ['M' => 'Masculin', 'F' => 'Féminin'],
            'niveaux' => $this->niveaux(),
            'classes' => $this->classes(),
            'annee' => $this->anneeDeTravail()?->intitule ?? 'Aucune année',
        ]);
    }

           /** @return Collection<int, Eleve> */
        private function doublons(): Collection
        {
            if (trim($this->nom) === '' || trim($this->prenoms) === '' || $this->naissance === '') {
                return new Collection;
            }

            return RechercheDoublons::pour(['nom' => $this->nom, 'prenoms' => $this->prenoms, 'date_naissance' => $this->naissance]);
        }

        /** @return array<int, string> */
        private function niveaux(): array
        {
            return Niveau::query()->where('actif', true)->orderBy('ordre')->pluck('libelle', 'id')->all();
        }

        /** @return array<int, string> classes du niveau choisi, pour l'année de travail */
        private function classes(): array
        {
            return ClasseAnnuelle::query()
                ->where('annee_scolaire_id', $this->anneeDeTravail()?->id)
                ->where('niveau_id', (int) $this->niveau)
                ->orderBy('libelle')->pluck('libelle', 'id')->all();
        }

}
