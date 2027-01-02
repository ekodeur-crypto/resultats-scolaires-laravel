<?php

namespace App\Livewire\Administration\Eleves;

use App\Actions\Administration\Comptes\OuvrirCompte;
use App\Actions\Eleves\ChangerStatutInscription;
use App\Actions\Parents\EnregistrerParent;
use App\Enums\StatutInscription;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Livewire\Concerns\OngletsProteges;
use App\Livewire\Concerns\RetourListe;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\ParentEleve;
use App\Support\Autorisation\Autorisation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Élèves, parents et demandes d'inscription, en trois onglets (maquettes « Élèves », « Parents », « Inscriptions »).
 * Listes filtrées par le périmètre (SEC-003) ; les comptes élève et parent s'ouvrent d'ici.
 */
#[Title('Élèves')]
class GestionEleves extends Component
{
    use AnneeDeTravail, OngletsProteges, RetourListe;

    private const FILTRES = ['recherche', 'classe', 'etat'];

    #[Url(as: 'onglet')]
    public string $onglet = 'eleves';

    public string $recherche = '';

    public string $classe = 'toutes';

    public string $etat = 'tous';

    public string $rechercheParent = '';

    public bool $formulaireParent = false;

    /** @var array{nom: string, prenoms: string, telephone: string} */
    public array $nouveauParent = ['nom' => '', 'prenoms' => '', 'telephone' => ''];

    /** @var array{identifiant?: string, motDePasse?: string} mot de passe provisoire, montré une seule fois */
    public array $acces = [];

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

    public function ouvrirCompteEleve(int $id, OuvrirCompte $ouverture): void
    {
        $this->authorize('utilisateurs.creer_compte_eleve');
        $eleve = Autorisation::limiter(Eleve::query(), auth()->user(), 'eleves.consulter')->findOrFail($id);
        $this->ouvrirCompte($ouverture, $eleve);
    }

    public function ouvrirCompteParent(int $id, OuvrirCompte $ouverture): void
    {
        $this->authorize('utilisateurs.creer_compte_parent');
        $parent = Autorisation::limiter(ParentEleve::query(), auth()->user(), 'parents.consulter')->findOrFail($id);
        $this->ouvrirCompte($ouverture, $parent);
    }

    public function annulerParent(): void
    {
        $this->authorize('parents.creer');
        $this->reset('formulaireParent', 'nouveauParent');
        $this->resetValidation();
    }

    public function creerParent(EnregistrerParent $enregistrer): void
    {
        $this->authorize('parents.creer');
        $dossier = null;
        $this->executerOperation(function () use ($enregistrer, &$dossier): void {
            $dossier = $enregistrer->executer(auth()->user(), array_map(fn (string $v): ?string => $v === '' ? null : $v, $this->nouveauParent));
        });

        // On enchaîne sur l'association : sans enfant, un parent n'a pas de compte (RB-PAR-004).
        $this->redirectRoute('administration.eleves.parents.enfants', $dossier->id);
    }

    private function ouvrirCompte(OuvrirCompte $ouverture, Eleve|ParentEleve $personne): void
    {
        $this->acces = [];
        $this->executerOperation(function () use ($ouverture, $personne): void {
            [$compte, $motDePasse] = $ouverture->executer(auth()->user(), $personne);
            $this->acces = ['identifiant' => $compte->identifiant, 'motDePasse' => $motDePasse];
        });
    }

    public function render(): View
    {
        $this->cadrerOnglet();

        $annee = $this->anneeDeTravail();

        $classes = $annee === null ? [] : ClasseAnnuelle::query()
            ->where('annee_scolaire_id', $annee->id)->orderBy('libelle')->pluck('libelle', 'id')->all();
        $eleves = $this->onglet === 'eleves' && $annee !== null ? $this->eleves($annee->id) : null;

        return view('livewire.administration.eleves.gestion-eleves', [
            'onglets' => $this->onglets(),
            'eleves' => $eleves,
            'referenceListe' => $this->referenceListe,
            'focusRetour' => $this->focusRetour,
            'parents' => $this->onglet === 'parents' ? $this->parents() : [],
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

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    private function eleves(int $annee): LengthAwarePaginator
    {
        $filtreInscription = fn ($q) => $q->where('annee_scolaire_id', $annee)
            ->when($this->classe !== 'toutes', fn ($q) => $q->where('classe_annuelle_id', (int) $this->classe))
            ->when($this->etat !== 'tous', fn ($q) => $q->where('statut', $this->etat));

        $eleves = Autorisation::limiter(Eleve::query(), auth()->user(), 'eleves.consulter')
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
            ->orderBy('nom')->orderBy('prenoms')->orderBy('id');

        return $this->paginerListe($eleves, 'eleve')
            ->through(fn (Eleve $e): array => [
                'id' => $e->id,
                'nom' => $e->nom.' '.$e->prenoms,
                'matricule' => $e->matricule,
                'classe' => $e->inscriptions->first()?->classeAnnuelle?->libelle ?? '—',
                'sexe' => $e->sexe->libelle(),
                'etat' => $e->inscriptions->first()?->statut,
                'compte' => $e->user_id !== null,
            ]);
    }

    /** @return list<array<string, mixed>> */
    private function parents(): array
    {
        return Autorisation::limiter(ParentEleve::query(), auth()->user(), 'parents.consulter')
            ->when(trim($this->rechercheParent) !== '', fn ($q) => $q->where(fn ($s) => $s->where('nom', 'like', "%{$this->rechercheParent}%")->orWhere('prenoms', 'like', "%{$this->rechercheParent}%")))
            ->with('enfants')->orderBy('nom')->orderBy('prenoms')->get()
            ->map(fn (ParentEleve $p): array => [
                'id' => $p->id,
                'nom' => $p->nomComplet(),
                'enfants' => $p->enfants->map(fn (Eleve $e): string => $e->nomComplet())->implode(', ') ?: '—',
                'nombre' => $p->enfants->count(),
                'contact' => $p->telephone ?? '—',
                'compte' => $p->user_id !== null,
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
