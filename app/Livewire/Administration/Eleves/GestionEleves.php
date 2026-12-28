<?php

namespace App\Livewire\Administration\Eleves;

use App\Actions\Eleves\ChangerStatutInscription;
use App\Enums\StatutInscription;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Livewire\Concerns\OngletsProteges;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Support\Autorisation\Autorisation;
use App\Support\DonneesDemoEtablissement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
* Élèves, parents et demandes d'inscription, en trois onglets (maquettes « Élèves », « Parents », « Inscriptions »).
* Élèves et inscriptions réels, filtrés par le périmètre (SEC-003). L'onglet Parents est encore en démonstration.
 */
#[Title('Élèves')]
class GestionEleves extends Component
{
    use AnneeDeTravail, OngletsProteges;

    #[Url(as: 'onglet')]
    public string $onglet = 'eleves';

    public string $recherche = '';

    public string $classe = 'toutes';

    public string $etat = 'tous';

    public string $rechercheParent = '';

    /** @return array<string, array{string, string}> */
    private function ongletsPossibles(): array
    {
        return [
            'eleves' => ['Élèves', 'eleves.consulter'],
            'parents' => ['Parents', 'parents.consulter'],
            'inscriptions' => ['Inscriptions', 'inscriptions.consulter'],
        ];
    }

        /** Fait passer une inscription à l'étape suivante : soumise, puis validée (RB-ELE-004). */
    public function avancer(int $id, ChangerStatutInscription $changement): void
    {
        $inscription = Autorisation::limiter(Inscription::query(), auth()->user(), 'inscriptions.consulter')->findOrFail($id);

        $suivant = $inscription->statut === StatutInscription::EnPreparation
            ? StatutInscription::EnAttenteValidation
            : StatutInscription::Validee;

        $this->executerOperation(fn () => $changement->executer(auth()->user(), $inscription, $suivant));

        session()->flash('statut', 'Inscription : '.$suivant->libelle().'.');
    }
    public function render(): View
    {
        $this->cadrerOnglet();

        $annee = $this->anneeDeTravail();

        $parents = array_values(array_filter(
            DonneesDemoEtablissement::parents(),
            fn (array $p): bool => $this->rechercheParent === '' || mb_stripos($p['nom'], $this->rechercheParent) !== false,
        ));

        $classes = $annee === null ? [] : ClasseAnnuelle::query()
        ->where('annee_scolaire_id', $annee->id)->orderBy('libelle')->pluck('libelle', 'id')->all();

        return view('livewire.administration.eleves.gestion-eleves', [
            'onglets' => $this->onglets(),
            'eleves' => $this->onglet === 'eleves' ? $this->eleves($annee?->id) : [],
            'parents' => $parents,
            'inscriptions' => $this->onglet === 'inscriptions' ? $this->inscriptions($annee?->id) : [],
            'optionsClasses' => ['toutes' => 'Toutes les classes'] + $classes,
            'optionsEtats' => ['tous' => 'Tous les états'] + array_column(
                array_map(fn (StatutInscription $s): array => [$s->value, $s->libelle()], StatutInscription::cases()),
                1,
                0,
            ),
                'annee' => $annee?->intitule ?? '—',
        ]);

    }

    /** @return list<array<string, mixed>> */
    private function eleves(?int $annee): array
    {
        $filtreInscription = fn ($q) => $q->where('annee_scolaire_id', $annee)
            ->when($this->classe !== 'toutes', fn ($q) => $q->where('classe_annuelle_id', (int) $this->classe))
            ->when($this->etat !== 'tous', fn ($q) => $q->where('statut', $this->etat));

        return Autorisation::limiter(Eleve::query(), auth()->user(), 'eleves.consulter')
            ->whereNull('fusionne_dans_id')
            // Chaque mot cherché doit se trouver dans le nom, les prénoms ou le matricule.
            ->where(function ($q): void {
                foreach (preg_split('/\s+/', trim($this->recherche), flags: PREG_SPLIT_NO_EMPTY) as $mot) {
                    $q->where(fn ($q) => $q->where('nom', 'like', "%{$mot}%")
                        ->orWhere('prenoms', 'like', "%{$mot}%")
                        ->orWhere('matricule', 'like', "%{$mot}%"));
                }
            })
            ->when($this->classe !== 'toutes' || $this->etat !== 'tous', fn ($q) => $q->whereHas('inscriptions', $filtreInscription))
            ->with(['inscriptions' => fn ($q) => $q->where('annee_scolaire_id', $annee)->latest('id')->with('classeAnnuelle')])
            ->orderBy('nom')->orderBy('prenoms')->get()
            ->map(fn (Eleve $e): array => [
                'id' => $e->id,
                'nom' => $e->nom.' '.$e->prenoms,
                'matricule' => $e->matricule,
                'classe' => $e->inscriptions->first()?->classeAnnuelle?->libelle ?? '—',
                'sexe' => $e->sexe->libelle(),
                'etat' => $e->inscriptions->first()?->statut,
            ])->all();
    }

    /** @return list<array<string, mixed>> inscriptions qui attendent encore une étape */
    private function inscriptions(?int $annee): array
    {
        return Autorisation::limiter(Inscription::query(), auth()->user(), 'inscriptions.consulter')
            ->where('annee_scolaire_id', $annee)
            ->whereIn('statut', [StatutInscription::EnPreparation, StatutInscription::EnAttenteValidation])
            ->with(['eleve', 'classeAnnuelle'])
            ->orderBy('id')->get()
            ->map(fn (Inscription $i): array => [
                'id' => $i->id,
                'candidat' => $i->eleve->nomComplet(),
                'classe' => $i->classeAnnuelle?->libelle ?? '—',
                'recu' => $i->date_inscription->format('d/m/Y'),
                'etat' => $i->statut,
            ])->all();
    }
}
