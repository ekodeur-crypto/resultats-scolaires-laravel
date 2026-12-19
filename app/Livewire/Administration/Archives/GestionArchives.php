<?php

namespace App\Livewire\Administration\Archives;

use App\Enums\EtatSauvegarde;
use App\Support\DonneesDemoArchives;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Archives, journal d'audit et sauvegardes, en trois onglets (maquettes « Archives », « Journal d'audit »,
 * « Sauvegardes », « Restaurer une sauvegarde »). MAQUETTE : rien n'est enregistré ni restauré.
 * L'onglet est dans l'adresse (?onglet=journal).
 *
 * Les archives sont consultables en lecture seule. Le journal d'audit ne se modifie ni ne se supprime jamais
 * (RB-AUD-002) ; son export suit les mêmes restrictions que la consultation (SEC-010). La restauration est
 * une opération sensible : mot de passe exigé, opération journalisée, données saisies depuis perdues.
 *
 * À faire au lot 10 : $this->authorize() avec une permission propre (SEC-002, SEC-004), vérification du mot
 * de passe de l'utilisateur connecté (Hash::check, limitation de tentatives), Action RestaurerSauvegarde
 * en transaction, audit.
 */
#[Title('Archives et audit')]
class GestionArchives extends Component
{
    #[Url(as: 'onglet')]
    public string $onglet = 'archives';

    public string $recherche = '';

    public string $utilisateur = 'tous';

    public string $periode = '30j';

    #[Locked]
    public ?string $restaurationId = null;

    public string $motDePasse = '';

    public function mount(): void
    {
        if (! array_key_exists($this->onglet, $this->onglets())) {
            $this->onglet = 'archives';
        }
    }

    /** @return array<string, string> */
    private function onglets(): array
    {
        return ['archives' => 'Archives', 'journal' => 'Journal d’audit', 'sauvegardes' => 'Sauvegardes'];
    }

    public function ouvrirRestauration(string $id): void
    {
        $sauvegarde = DonneesDemoArchives::sauvegardes()[$id] ?? null;

        if ($sauvegarde !== null && $sauvegarde['etat'] === EtatSauvegarde::Reussie) {
            $this->restaurationId = $id;
            $this->motDePasse = '';
            $this->resetValidation();
        }
    }

    public function annuler(): void
    {
        $this->restaurationId = null;
        $this->motDePasse = '';
        $this->resetValidation();
    }

    public function restaurer(): void
    {
        $this->validate(
            ['motDePasse' => ['required']],
            ['motDePasse.required' => 'Saisissez votre mot de passe pour confirmer votre identité.'],
        );

        // TODO lot 10 : Hash::check($this->motDePasse, auth()->user()->password) avec limitation de tentatives,
        // puis Action RestaurerSauvegarde (transaction, audit). Le mot de passe n'est jamais journalisé.
        session()->flash('statut', 'Restauration demandée (maquette : rien n’est restauré).');
        $this->annuler();
    }

    public function creerSauvegarde(): void
    {
        // TODO lot 10 : Action CreerSauvegarde (file d'attente, audit).
        session()->flash('statut', 'Sauvegarde demandée (maquette : rien n’est créé).');
    }

    public function render(): View
    {
        $journal = array_values(array_filter(
            DonneesDemoArchives::journal(),
            fn (array $l): bool => ($this->recherche === '' || mb_stripos($l['action'], $this->recherche) !== false || mb_stripos($l['objet'], $this->recherche) !== false || mb_stripos($l['utilisateur'], $this->recherche) !== false)
                && ($this->utilisateur === 'tous' || $l['utilisateur'] === $this->utilisateur),
        ));

        $noms = array_values(array_unique(array_column(DonneesDemoArchives::journal(), 'utilisateur')));

        $sauvegardes = DonneesDemoArchives::sauvegardes();

        return view('livewire.administration.archives.gestion-archives', [
            'onglets' => $this->onglets(),
            'sousTitres' => ['archives' => 'Années clôturées', 'journal' => 'Actions sensibles et modifications', 'sauvegardes' => 'Sauvegardes'],
            'archives' => DonneesDemoArchives::archives(),
            'journal' => $journal,
            'sauvegardes' => $sauvegardes,
            'optionsUtilisateurs' => ['tous' => 'Tous'] + array_combine($noms, $noms),
            'optionsPeriodes' => ['30j' => '30 derniers jours'],
            'dateRestauration' => $this->restaurationId !== null ? ($sauvegardes[$this->restaurationId]['date'] ?? '') : '',
        ]);
    }
}
