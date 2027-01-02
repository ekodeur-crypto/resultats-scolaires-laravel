<?php

namespace App\Livewire\Administration\Annees;

use App\Actions\AnneesScolaires\ActiverAnnee;
use App\Actions\AnneesScolaires\DefinirPeriodes;
use App\Enums\StatutAnnee;
use App\Enums\TypePeriode;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\AnneeScolaire;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Années scolaires : liste, dates des périodes et activation (F-ANN-001, F-ANN-003). */
#[Title('Années scolaires')]
class ListeAnnees extends Component
{
    use AnneeDeTravail;

    #[Locked]
    public ?int $aActiver = null;

    #[Locked, Url(as: 'periodes')]
    public ?int $periodesDe = null;

    #[Locked]
    public bool $retourExamen = false;

    public string $typePeriodes = 'trimestre';

    /** @var list<array{date_debut: string, date_fin: string}> */
    public array $datesPeriodes = [];

    public function mount(): void
    {
        if ($this->periodesDe !== null) {
            $this->ouvrirPeriodes($this->periodesDe);
            $this->retourExamen = request()->query('retour') === 'examen' && auth()->user()->can('examens.creer');
        }
    }

    public function ouvrirActivation(int $id): void
    {
        $this->authorize('annees.activer');
        $this->aActiver = $id;
        $this->resetValidation();
    }

    public function ouvrirPeriodes(int $id): void
    {
        $this->authorize('annees.preparer');
        $annee = AnneeScolaire::query()->with('periodes')->findOrFail($id);
        abort_if($annee->statut === StatutAnnee::Cloturee, 403);
        $this->aActiver = null;
        $this->periodesDe = $annee->id;
        $this->typePeriodes = $annee->periodes->first()?->type->value ?? TypePeriode::Trimestre->value;
        $this->datesPeriodes = $this->datesPour($annee, TypePeriode::from($this->typePeriodes));
        $this->resetValidation();
    }

    public function updatedTypePeriodes(): void
    {
        if ($this->periodesDe === null) {
            return;
        }

        $this->authorize('annees.preparer');
        $annee = AnneeScolaire::query()->with('periodes')->findOrFail($this->periodesDe);
        $typeEnregistre = $annee->periodes->first()?->type;
        if ($typeEnregistre !== null) {
            $this->typePeriodes = $typeEnregistre->value;

            return;
        }

        $type = TypePeriode::tryFrom($this->typePeriodes);
        abort_if($type === null, 422);
        $this->datesPeriodes = $this->datesPour($annee, $type);
        $this->resetValidation();
    }

    public function enregistrerPeriodes(DefinirPeriodes $definir): void
    {
        $this->authorize('annees.preparer');
        $annee = AnneeScolaire::query()->findOrFail($this->periodesDe);
        $type = TypePeriode::from($this->typePeriodes);

        try {
            $definir->executer(auth()->user(), $annee, $this->datesPeriodes, $type);
        } catch (ValidationException $refus) {
            $this->signalerErreursPeriodes($refus, $annee, $type);
        }

        $this->resetValidation();
        $this->periodesDe = null;
        $message = $type->libelle().'s enregistrés.';
        if ($this->retourExamen) {
            session()->flash('statut', $message);
            $this->redirectRoute('administration.examens.create');

            return;
        }

        $this->signalerSucces($message);
    }

    public function annuler(): void
    {
        $this->aActiver = null;
        $this->periodesDe = null;
        $this->resetValidation();
        if ($this->retourExamen) {
            $this->redirectRoute('administration.examens.create');
        }
    }

    public function activer(ActiverAnnee $activation): void
    {
        $this->authorize('annees.activer');
        $annee = AnneeScolaire::query()->findOrFail($this->aActiver);
        $this->executerOperation(fn () => $activation->executer(auth()->user(), $annee));
        $this->aActiver = null;
        $this->signalerSucces("L’année {$annee->intitule} est l’année courante.");
    }

    /** @return array{annee?: int|null} */
    protected function contexteRefus(): array
    {
        return ['annee' => $this->aActiver ?? $this->periodesDe];
    }

    public function render(): View
    {
        $annees = AnneeScolaire::query()->with('periodes:id,annee_scolaire_id,type')->orderByDesc('date_debut')->get();

        return view('livewire.administration.annees.liste-annees', [
            'annees' => $annees,
            'anneePeriodes' => $annees->find($this->periodesDe),
            'anneeActivation' => $annees->find($this->aActiver),
        ]);
    }

    /** Le lien de préparation concerne l’activation, jamais une date du panneau déjà ouvert (F-ANN-003). */
    private function signalerErreursPeriodes(ValidationException $refus, AnneeScolaire $annee, TypePeriode $type): never
    {
        $erreurs = [];
        foreach ($refus->errors() as $cle => $messages) {
            if ($cle === 'periodes') {
                throw ValidationException::withMessages(['datesPeriodes' => "Indiquez les {$type->nombre()} {$type->value}s."]);
            }
            if (! preg_match('/^periodes\.(\d+)\.(date_debut|date_fin)$/', $cle, $correspondances)) {
                $this->signalerRefus($refus);
            }

            $rang = (int) $correspondances[1];
            $champ = $correspondances[2];
            $regles = $refus->validator->failed()[$cle] ?? [];
            $dates = $this->datesPeriodes[$rang];
            if (isset($regles['Required'])) {
                $message = $champ === 'date_debut' ? 'Indiquez la date de début.' : 'Indiquez la date de fin.';
            } elseif (isset($regles['DateFormat'])) {
                $message = 'Choisissez une date valide.';
            } elseif (isset($regles['After'])) {
                $message = 'La fin doit être après le début de la période.';
            } elseif ($dates['date_debut'] < $annee->date_debut->toDateString()) {
                $message = 'Le début doit être au plus tôt le '.$annee->date_debut->format('d/m/Y').'.';
            } elseif ($dates['date_fin'] > $annee->date_fin->toDateString()) {
                $champ = 'date_fin';
                $message = 'La fin doit être au plus tard le '.$annee->date_fin->format('d/m/Y').'.';
            } elseif ($rang > 0 && $dates['date_debut'] <= $this->datesPeriodes[$rang - 1]['date_fin']) {
                $precedent = $rang === 1 ? '1er' : $rang.'e';
                $message = 'Le '.($rang + 1)."e {$type->value} doit commencer après la fin du {$precedent}.";
            } else {
                $message = $messages[0];
            }

            $erreurs["datesPeriodes.{$rang}.{$champ}"] = $message;
        }

        throw ValidationException::withMessages($erreurs);
    }

    /** @return list<array{date_debut: string, date_fin: string}> */
    private function datesPour(AnneeScolaire $annee, TypePeriode $type): array
    {
        $existantes = $annee->periodes->where('type', $type)->sortBy('numero')->values();

        if ($existantes->count() === $type->nombre()) {
            return $existantes->map(fn ($periode): array => [
                'date_debut' => $periode->date_debut->toDateString(),
                'date_fin' => $periode->date_fin->toDateString(),
            ])->all();
        }

        $debut = $annee->date_debut->toDateString();
        $fin = $annee->date_fin->toDateString();
        $an = $annee->date_debut->year;

        if ($type === TypePeriode::Semestre) {
            return [
                ['date_debut' => $debut, 'date_fin' => "{$an}-12-18"],
                ['date_debut' => ($an + 1).'-01-04', 'date_fin' => $fin],
            ];
        }

        return [
            ['date_debut' => $debut, 'date_fin' => "{$an}-12-18"],
            ['date_debut' => ($an + 1).'-01-04', 'date_fin' => ($an + 1).'-03-26'],
            ['date_debut' => ($an + 1).'-04-12', 'date_fin' => $fin],
        ];
    }
}
