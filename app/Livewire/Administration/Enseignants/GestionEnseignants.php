<?php

namespace App\Livewire\Administration\Enseignants;

use App\Actions\Administration\Comptes\OuvrirCompte;
use App\Actions\Enseignants\AffecterEnseignant;
use App\Actions\Enseignants\EnregistrerEnseignant;
use App\Actions\Enseignants\RemplacerEnseignant;
use App\Enums\EtatAffectation;
use App\Enums\NatureRemplacement;
use App\Enums\StatutEnseignant;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Livewire\Concerns\OngletsProteges;
use App\Models\Affectation;
use App\Models\ClasseAnnuelle;
use App\Models\Enseignant;
use App\Models\Matiere;
use App\Support\Autorisation\Autorisation;
use App\Support\Pedagogie\ProgrammeClasse;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Enseignants, affectations et remplacements (F-ENS-001 à 004). L'onglet est dans l'adresse.
 * Un enseignant ne saisit que les notes des classes et matières qui lui sont affectées (SEC-003).
 */
#[Title('Enseignants')]
class GestionEnseignants extends Component
{
    use AnneeDeTravail, OngletsProteges;

    #[Url(as: 'onglet')]
    public string $onglet = 'enseignants';

    public string $recherche = '';

    public bool $formulaire = false;

    /** @var array<string, string> */
    public array $saisie = ['nom' => '', 'prenoms' => '', 'telephone' => ''];

    /** @var array<string, string> identifiant et mot de passe provisoire, montrés une seule fois */
    public array $acces = [];

    /** @var array<string, string> enseignant choisi, par « classe-matière » */
    public array $choix = [];

    public string $absent = '';

    public string $remplacant = '';

    public string $classeMatiere = '';

    public string $debut = '';

    public string $fin = '';

    /** @return array<string, array{string, string}> */
    private function ongletsPossibles(): array
    {
        return [
            'enseignants' => ['Enseignants', 'enseignants.consulter'],
            'affectations' => ['Affectations', 'affectations.consulter_toutes'],
            'remplacements' => ['Remplacements', 'affectations.remplacer'],
        ];
    }

    public function annuler(): void
    {
        $this->authorize('enseignants.creer');
        $this->reset('saisie', 'formulaire');
        $this->resetValidation();
    }

    public function creer(EnregistrerEnseignant $enregistrer): void
    {
        $this->authorize('enseignants.creer');
        $this->validate([
            'saisie.nom' => ['required', 'string', 'max:120'],
            'saisie.prenoms' => ['required', 'string', 'max:120'],
        ], attributes: ['saisie.nom' => 'nom', 'saisie.prenoms' => 'prénoms']);

        $this->executerOperation(fn () => $enregistrer->executer(auth()->user(), [
            'nom' => $this->saisie['nom'],
            'prenoms' => $this->saisie['prenoms'],
            'telephone' => $this->saisie['telephone'] ?: null,
        ]));

        $this->reset('saisie', 'formulaire');
        session()->flash('statut', 'Enseignant enregistré.');
    }

    public function ouvrirCompte(int $id, OuvrirCompte $ouverture): void
    {
        $this->authorize('utilisateurs.creer_enseignant');
        $enseignant = Autorisation::limiter(Enseignant::query(), auth()->user(), 'enseignants.consulter')->findOrFail($id);

        // Identifiant proposé : prénom.nom, sans accents.
        $identifiant = str($enseignant->prenoms)->before(' ')->slug('').'.'.str($enseignant->nom)->slug('');

        $this->executerOperation(function () use ($ouverture, $enseignant, $identifiant): void {
            [$compte, $motDePasse] = $ouverture->executer(auth()->user(), $enseignant, $identifiant);
            $this->acces = ['identifiant' => $compte->identifiant, 'motDePasse' => $motDePasse];
        });
    }

    public function affecter(int $classe, int $matiere, AffecterEnseignant $affectation): void
    {
        $this->authorize('affectations.creer');
        $enseignant = Enseignant::query()->find((int) ($this->choix["{$classe}-{$matiere}"] ?? 0));

        if ($enseignant === null) {
            $this->signalerErreur('Choisissez d’abord un enseignant sur cette ligne.');

            return;
        }

        $this->executerOperation(fn () => $affectation->executer(
            auth()->user(), $enseignant, ClasseAnnuelle::query()->findOrFail($classe), Matiere::query()->findOrFail($matiere),
        ));

        session()->flash('statut', 'Affectation enregistrée.');
    }

    public function updatedAbsent(): void
    {
        $this->classeMatiere = '';
    }

    public function enregistrerRemplacement(RemplacerEnseignant $remplacement): void
    {
        $this->authorize('affectations.remplacer');

        $this->validate([
            'absent' => ['required'],
            'remplacant' => ['required', 'different:absent'],
            'classeMatiere' => ['required'],
            'debut' => ['required', 'date'],
            'fin' => ['required', 'date', 'after_or_equal:debut'],
        ], [
            'absent.required' => 'Choisissez l’enseignant absent.',
            'remplacant.required' => 'Choisissez le remplaçant.',
            'remplacant.different' => 'Le remplaçant doit être une autre personne que l’enseignant absent.',
            'classeMatiere.required' => 'Choisissez la classe et la matière.',
            'debut.required' => 'Indiquez le début du remplacement.',
            'fin.required' => 'Indiquez la fin du remplacement.',
            'fin.after_or_equal' => 'La fin ne peut pas précéder le début.',
        ]);

        $affectation = Affectation::query()->where('enseignant_id', (int) $this->absent)->findOrFail((int) $this->classeMatiere);

        $this->executerOperation(fn () => $remplacement->executer(auth()->user(), $affectation, Enseignant::query()->findOrFail((int) $this->remplacant), [
            'nature' => NatureRemplacement::Temporaire->value,
            'debut' => $this->debut,
            'fin' => $this->fin,
        ]));

        $this->annulerRemplacement();
        session()->flash('statut', 'Remplacement enregistré.');
    }

    public function annulerRemplacement(): void
    {
        $this->reset('absent', 'remplacant', 'classeMatiere', 'debut', 'fin');
        $this->resetValidation();
    }

    public function render(): View
    {
        $this->cadrerOnglet();

        $annee = $this->anneeDeTravail();
        $actifs = Enseignant::query()->where('statut', StatutEnseignant::Actif)->orderBy('nom')->orderBy('prenoms')->get()
            ->mapWithKeys(fn (Enseignant $e): array => [$e->id => $e->nomComplet()])->all();

        $enCours = Affectation::query()->enCoursOuAVenir()->where('annee_scolaire_id', $annee?->id)
            ->with(['enseignant', 'matiere', 'classeAnnuelle'])->orderBy('debut')->get();

        return view('livewire.administration.enseignants.gestion-enseignants', [
            'onglets' => $this->onglets(),
            'enseignants' => $this->onglet === 'enseignants' ? $this->enseignants($annee?->id) : [],
            'affectations' => $this->onglet === 'affectations' ? $this->affectations($annee?->id, $enCours) : [],
            'choixEnseignants' => $actifs,
            'choixClassesMatieres' => $enCours->where('enseignant_id', (int) $this->absent)
                ->mapWithKeys(fn (Affectation $a): array => [$a->id => $a->classeAnnuelle->libelle.' · '.$a->matiere->libelle])->all(),
            'annee' => $annee?->intitule ?? '—',
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function enseignants(?int $annee): array
    {
        return Autorisation::limiter(Enseignant::query(), auth()->user(), 'enseignants.consulter')
            ->where(function ($q): void {
                foreach (preg_split('/\s+/', trim($this->recherche), flags: PREG_SPLIT_NO_EMPTY) as $mot) {
                    $q->where(fn ($q) => $q->where('nom', 'like', "%{$mot}%")->orWhere('prenoms', 'like', "%{$mot}%"));
                }
            })
            ->with(['affectations' => fn ($q) => $q->where('annee_scolaire_id', $annee)->with(['matiere', 'classeAnnuelle'])])
            ->orderBy('nom')->orderBy('prenoms')->get()
            ->map(fn (Enseignant $e): array => [
                'id' => $e->id,
                'nom' => $e->nomComplet(),
                'matiere' => $e->affectations->pluck('matiere.libelle')->unique()->implode(', ') ?: '—',
                'classes' => $e->affectations->pluck('classeAnnuelle.libelle')->unique()->implode(', ') ?: '—',
                'actif' => $e->statut === StatutEnseignant::Actif,
                'compte' => $e->user_id !== null,
            ])->all();
    }

    /** @return list<array<string, mixed>> une ligne par classe et par matière du programme */
    private function affectations(?int $annee, $enCours): array
    {
        $lignes = [];
        $classes = Autorisation::limiter(ClasseAnnuelle::query(), auth()->user(), 'affectations.consulter_toutes')
            ->where('annee_scolaire_id', $annee)->orderBy('libelle')->get();

        foreach ($classes as $classe) {
            foreach (ProgrammeClasse::matieres($classe) as $programme) {
                $noms = $enCours->where('classe_annuelle_id', $classe->id)->where('matiere_id', $programme->matiere_id)
                    ->map(fn (Affectation $a): string => $a->enseignant->nomComplet())->unique()->implode(', ');

                // La liste déroulante a besoin que sa propriété existe.
                $this->choix["{$classe->id}-{$programme->matiere_id}"] ??= '';

                $lignes[] = [
                    'classeId' => $classe->id,
                    'matiereId' => $programme->matiere_id,
                    'classe' => $classe->libelle,
                    'matiere' => $programme->matiere->libelle,
                    'enseignant' => $noms ?: null,
                    'etat' => $noms ? EtatAffectation::Affectee : EtatAffectation::AAffecter,
                ];
            }
        }

        return $lignes;
    }
}
