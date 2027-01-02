<?php

namespace App\Livewire\Administration\Eleves;

use App\Actions\Eleves\EnregistrerEleve;
use App\Enums\Sexe;
use App\Enums\StatutAssociation;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\Eleve;
use App\Support\Autorisation\Autorisation;
use App\Support\Eleves\ParcoursEleve;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Dossier d'un élève : identité, parents, parcours, modification (F-ELE-002, F-ELE-010, SEC-003). */
#[Title('Dossier élève')]
class DossierEleve extends Component
{
    use AnneeDeTravail;

    #[Locked]
    public int $eleveId;

    #[Locked]
    public ?string $retour = null;

    public bool $edition = false;

    /** @var array<string, string> */
    public array $saisie = [];

    public function mount(string $eleve): void
    {
        $this->eleveId = (int) $eleve;
        $this->dossier();
        $reference = request()->query('retour');
        if (is_string($reference) && preg_match('/^[a-zA-Z0-9]{20}-\d{1,2}$/D', $reference)) {
            $this->retour = $reference;
        }
    }

    public function ouvrirEdition(): void
    {
        $this->authorize('eleves.modifier');
        $dossier = $this->dossier();
        $this->saisie = [
            'nom' => $dossier->nom,
            'prenoms' => $dossier->prenoms,
            'date_naissance' => $dossier->date_naissance?->toDateString() ?? '',
            'lieu_naissance' => $dossier->lieu_naissance ?? '',
            'sexe' => $dossier->sexe->value,
            'telephone' => $dossier->telephone ?? '',
            'courriel' => $dossier->courriel ?? '',
            'adresse' => $dossier->adresse ?? '',
        ];
        $this->edition = true;
    }

    public function fermer(): void
    {
        $this->reset('edition', 'saisie');
        $this->resetValidation();
    }

    public function enregistrer(EnregistrerEleve $enregistrement): void
    {
        $this->authorize('eleves.modifier');
        $this->executerOperation(fn () => $enregistrement->executer(auth()->user(), [
            'nom' => $this->saisie['nom'] ?? '',
            'prenoms' => $this->saisie['prenoms'] ?? '',
            'date_naissance' => $this->saisie['date_naissance'] ?? '',
            'lieu_naissance' => ($this->saisie['lieu_naissance'] ?? '') === '' ? null : $this->saisie['lieu_naissance'],
            'sexe' => $this->saisie['sexe'] ?? '',
            'telephone' => ($this->saisie['telephone'] ?? '') === '' ? null : $this->saisie['telephone'],
            'courriel' => ($this->saisie['courriel'] ?? '') === '' ? null : $this->saisie['courriel'],
            'adresse' => ($this->saisie['adresse'] ?? '') === '' ? null : $this->saisie['adresse'],
        ], $this->dossier(), [$this->eleveId]));

        $this->fermer();
        session()->flash('statut', 'Dossier enregistré.');
    }

    public function render(): View
    {
        $dossier = $this->dossier()->load(['associationsParentales' => fn ($q) => $q->where('statut', StatutAssociation::Active)->with('parent')]);
        $annee = $this->anneeDeTravail();
        $inscription = $dossier->inscriptions()->where('annee_scolaire_id', $annee?->id)->with('classeAnnuelle')->latest('id')->first();
        $parcours = [];

        if (auth()->user()->can('eleves.consulter_historique')) {
            $parcours = ParcoursEleve::pour(auth()->user(), $dossier)->map(fn ($ligne): array => [
                'annee' => $ligne->anneeScolaire->intitule,
                'classe' => $ligne->classeAnnuelle?->libelle ?? '—',
                'decision' => $ligne->statut->libelle(),
            ])->all();
        }

        return view('livewire.administration.eleves.dossier-eleve', [
            'eleve' => $dossier,
            'classe' => $inscription?->classeAnnuelle?->libelle ?? 'Sans classe',
            'etat' => $inscription?->statut,
            'parents' => $dossier->associationsParentales->map(fn ($lien): array => [
                'nom' => $lien->parent->nomComplet(),
                'lien' => $lien->lien->libelle(),
                'contact' => $lien->parent->telephone ?: ($lien->parent->courriel ?: '—'),
            ])->all(),
            'parcours' => $parcours,
            'sexes' => collect(Sexe::cases())->mapWithKeys(fn (Sexe $s): array => [$s->value => $s->libelle()])->all(),
        ]);
    }

    private function dossier(): Eleve
    {
        return Autorisation::limiter(Eleve::query(), auth()->user(), 'eleves.consulter')->findOrFail($this->eleveId);
    }
}
