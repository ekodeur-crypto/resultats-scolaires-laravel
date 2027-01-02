<?php

namespace App\Livewire\Administration\Eleves;

use App\Actions\Parents\AssocierParent;
use App\Actions\Parents\DissocierParent;
use App\Enums\LienParental;
use App\Enums\StatutAssociation;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\AssociationParentale;
use App\Models\Eleve;
use App\Models\ParentEleve;
use App\Support\Autorisation\Autorisation;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Association d'un parent à ses enfants (F-PAR-002, RB-PAR-001 à 005). On choisit toujours un élève précis. */
#[Title('Associer des enfants')]
class AssocierEnfants extends Component
{
    use AnneeDeTravail;

    #[Locked]
    public int $parentId;

    public string $recherche = '';

    #[Locked]
    public ?int $eleveChoisi = null;

    public string $lien = '';

    public string $motif = '';

    public function mount(string $parent): void
    {
        $this->parentId = (int) $parent;
        $this->fiche();
    }

    public function updatedRecherche(): void
    {
        $this->eleveChoisi = null;
    }

    public function choisir(string $eleve): void
    {
        $this->authorize('parents.associer');
        $this->eleveChoisi = $this->disponibles()->firstWhere('id', (int) $eleve)?->id;
    }

    public function changerEleve(): void
    {
        $this->eleveChoisi = null;
    }

    public function retirer(string $association, DissocierParent $dissocier): void
    {
        $this->authorize('parents.dissocier');
        $ligne = AssociationParentale::query()->where('parent_id', $this->fiche()->id)->findOrFail((int) $association);
        $this->executerOperation(fn () => $dissocier->executer(auth()->user(), $ligne, $this->motif));
        $this->motif = '';
        session()->flash('statut', 'Association retirée.');
    }

    public function enregistrer(AssocierParent $associer): void
    {
        $this->authorize('parents.associer');

        if ($this->eleveChoisi === null) {
            $this->addError('recherche', 'Choisissez un élève dans la liste.');

            return;
        }

        $this->validate(['lien' => ['required']], ['lien.required' => 'Choisissez le lien.']);
        $eleve = Eleve::query()->findOrFail($this->eleveChoisi);
        $this->executerOperation(fn () => $associer->executer(auth()->user(), $this->fiche(), $eleve, ['lien' => $this->lien]));
        $this->reset('eleveChoisi', 'lien', 'recherche');
        session()->flash('statut', 'Enfant associé.');
    }

    public function render(): View
    {
        $fiche = $this->fiche();

        return view('livewire.administration.eleves.associer-enfants', [
            'fiche' => $fiche,
            'associations' => $fiche->associations()->where('statut', StatutAssociation::Active)->with('eleve')->get(),
            'liens' => collect(LienParental::cases())->mapWithKeys(fn (LienParental $l) => [$l->value => $l->libelle()])->all(),
            'choisi' => $this->eleveChoisi === null ? null : Eleve::query()->find($this->eleveChoisi),
            'resultats' => $this->rechercher(),
        ]);
    }

    private function fiche(): ParentEleve
    {
        return Autorisation::limiter(ParentEleve::query(), auth()->user(), 'parents.consulter')->findOrFail($this->parentId);
    }

    /** @return Collection<int, Eleve> élèves du périmètre pas encore associés à ce parent */
    private function disponibles(): Collection
    {
        return Autorisation::limiter(Eleve::query(), auth()->user(), 'eleves.consulter')
            ->whereNull('fusionne_dans_id')
            ->whereNotIn('id', AssociationParentale::query()->where('parent_id', $this->parentId)->where('statut', StatutAssociation::Active)->select('eleve_id'))
            ->orderBy('nom')->orderBy('prenoms')->get();
    }

    /** @return Collection<int, Eleve> */
    private function rechercher(): Collection
    {
        $mots = preg_split('/\s+/', trim($this->recherche), flags: PREG_SPLIT_NO_EMPTY);

        if ($mots === []) {
            return collect();
        }

        return $this->disponibles()->filter(function (Eleve $e) use ($mots): bool {
            $texte = str($e->nom.' '.$e->prenoms.' '.$e->matricule)->ascii()->lower()->toString();

            return collect($mots)->every(fn (string $mot): bool => str_contains($texte, str($mot)->ascii()->lower()->toString()));
        })->take(20)->values();
    }
}
