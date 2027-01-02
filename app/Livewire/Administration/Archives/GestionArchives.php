<?php

namespace App\Livewire\Administration\Archives;

use App\Actions\Sauvegardes\DeclencherSauvegarde;
use App\Actions\Sauvegardes\RestaurerSauvegarde;
use App\Actions\Sauvegardes\VerifierSauvegarde;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Livewire\Concerns\OngletsProteges;
use App\Models\Eleve;
use App\Models\JournalAudit;
use App\Models\Sauvegarde;
use App\Models\User;
use App\Support\Archives\Archives;
use App\Support\Audit\ConsultationJournal;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use App\Support\Sauvegardes\Registre;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Archives en lecture seule, journal d'audit et sauvegardes (F-ARC, F-AUD, F-SAU). Chaque onglet a son droit. */
#[Title('Archives et audit')]
class GestionArchives extends Component
{
    use AnneeDeTravail, OngletsProteges;

    #[Url(as: 'onglet')]
    public string $onglet = 'archives';

    public string $recherche = '';

    public string $utilisateur = 'tous';

    public string $periode = '30j';

    public string $rechercheEleve = '';

    #[Locked]
    public ?int $eleveId = null;

    #[Locked]
    public ?int $restaurationId = null;

    public string $motDePasse = '';

    public string $motif = '';

    /** @return array<string, array{string, string}> */
    private function ongletsPossibles(): array
    {
        return [
            'archives' => ['Archives', 'archives.consulter'],
            'journal' => ['Journal d’audit', 'audit.consulter'],
            'sauvegardes' => ['Sauvegardes', 'sauvegardes.consulter'],
        ];
    }

    public function choisirEleve(int $id): void
    {
        $this->authorize('archives.consulter');
        $this->eleveId = $id;
    }

    public function fermerParcours(): void
    {
        $this->eleveId = null;
    }

    public function ouvrirRestauration(string $id): void
    {
        $this->authorize('sauvegardes.restaurer');

        if (Sauvegarde::query()->find((int) $id)?->utilisable()) {
            $this->restaurationId = (int) $id;
            $this->reset('motDePasse', 'motif');
            $this->resetValidation();
        }
    }

    public function annuler(): void
    {
        $this->restaurationId = null;
        $this->reset('motDePasse', 'motif');
        $this->resetValidation();
    }

    public function restaurer(RestaurerSauvegarde $restauration): void
    {
        $this->authorize('sauvegardes.restaurer');
        $this->validate(
            ['motDePasse' => ['required'], 'motif' => ['required']],
            ['motDePasse.required' => 'Saisissez votre mot de passe pour confirmer votre identité.', 'motif.required' => 'Indiquez le motif.'],
        );
        $sauvegarde = Sauvegarde::query()->findOrFail($this->restaurationId);

        try {
            $restauration->executer(auth()->user(), $sauvegarde, $this->motDePasse, $this->motif);
        } catch (ValidationException $refus) {
            // Les clés des refus deviennent celles des champs de la fenêtre.
            throw ValidationException::withMessages(['motDePasse' => collect($refus->errors())->flatten()->implode(' ')]);
        }

        session()->flash('statut', 'Sauvegarde restaurée.');
        $this->annuler();
    }

    public function creerSauvegarde(DeclencherSauvegarde $sauvegarde): void
    {
        $this->authorize('sauvegardes.declencher');
        $this->executerOperation(fn () => $sauvegarde->executer(auth()->user()));
        session()->flash('statut', 'Sauvegarde créée.');
    }

    public function verifier(int $id, VerifierSauvegarde $verification): void
    {
        $this->authorize('sauvegardes.verifier');
        $sauvegarde = Sauvegarde::query()->findOrFail($id);
        $bonne = false;
        $this->executerOperation(function () use ($verification, $sauvegarde, &$bonne): void {
            $bonne = $verification->executer(auth()->user(), $sauvegarde);
        });

        if (! $bonne) {
            $this->signalerErreur('Cette sauvegarde est abîmée : elle ne peut pas être restaurée.');

            return;
        }

        session()->flash('statut', 'Sauvegarde vérifiée : elle peut être restaurée.');
    }

    public function render(): View
    {
        $this->cadrerOnglet();

        return view('livewire.administration.archives.gestion-archives', [
            'onglets' => $this->onglets(),
            'sousTitres' => ['archives' => 'Années clôturées', 'journal' => 'Actions sensibles et modifications', 'sauvegardes' => 'Sauvegardes'],
            ...match ($this->onglet) {
                'archives' => $this->archives(),
                'journal' => $this->journal(),
                default => $this->sauvegardes(),
            },
        ]);
    }

    /** @return array<string, mixed> */
    private function archives(): array
    {
        $eleves = fn () => Autorisation::limiter(Eleve::query(), auth()->user(), 'archives.consulter');
        $recherche = trim($this->rechercheEleve);
        $eleve = $this->eleveId === null ? null : $eleves()->find($this->eleveId);

        return [
            'annees' => Archives::annees(auth()->user())->get(),
            'trouves' => $recherche === '' ? collect() : $eleves()
                ->where(fn ($q) => $q->where('nom', 'like', "%{$recherche}%")->orWhere('prenoms', 'like', "%{$recherche}%")->orWhere('matricule', 'like', "%{$recherche}%"))
                ->orderBy('nom')->limit(10)->get(),
            'eleve' => $eleve,
            'parcours' => $eleve === null ? collect() : Archives::parcours(auth()->user(), $eleve),
        ];
    }

    /** @return array<string, mixed> */
    private function journal(): array
    {
        $jours = ['7j' => 7, '30j' => 30, 'tout' => null];
        $duree = array_key_exists($this->periode, $jours) ? $jours[$this->periode] : 30;
        $recherche = trim($this->recherche);

        $lignes = ConsultationJournal::operations(auth()->user(), [
            'auteur' => $this->utilisateur === 'tous' ? null : (int) $this->utilisateur,
            'du' => $duree === null ? null : today()->subDays($duree)->toDateString(),
        ])
            ->when($recherche !== '', fn ($q) => $q->where(fn ($s) => $s->where('operation', 'like', "%{$recherche}%")->orWhere('ressource', 'like', "%{$recherche}%")))
            ->limit(100)->get();

        return [
            'journal' => $lignes,
            'libelles' => $lignes->mapWithKeys(fn (JournalAudit $l): array => [$l->id => Journal::libelle($l->operation)]),
            'optionsUtilisateurs' => ['tous' => 'Tous'] + User::query()->whereIn('id', JournalAudit::query()->select('user_id'))->orderBy('name')->pluck('name', 'id')->all(),
            'optionsPeriodes' => ['7j' => '7 derniers jours', '30j' => '30 derniers jours', 'tout' => 'Tout'],
        ];
    }

    /** @return array<string, mixed> */
    private function sauvegardes(): array
    {
        $choisie = $this->restaurationId === null ? null : Sauvegarde::query()->find($this->restaurationId);

        return [
            'sauvegardes' => Registre::sauvegardes(auth()->user())->limit(50)->get(),
            'separe' => Registre::emplacementSepare(),
            'dateRestauration' => $choisie?->date->format('d/m/Y à H:i') ?? '',
        ];
    }
}
