<?php

namespace App\Livewire\Administration\Acces;

use App\Enums\EtatUtilisateur;
use App\Support\DonneesDemoAcces;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Accès : utilisateurs, profils et délégations, en trois onglets (maquettes « Utilisateurs », « Profils »,
 * « Délégations »). MAQUETTE : données de démonstration. L'onglet est dans l'adresse (?onglet=profils).
 *
 * Un administrateur délégué ne peut pas publier les résultats ni valider les délibérations, sauf droit
 * explicite du proviseur. Gérer les comptes et les droits est sensible : permission propre (SEC-004),
 * contrôle côté serveur (SEC-002), audit de chaque changement (RB-AUD-002). À faire au lot 1.
 */
#[Title('Accès')]
class GestionAcces extends Component
{
    #[Url(as: 'onglet')]
    public string $onglet = 'utilisateurs';

    public string $recherche = '';

    public string $profil = 'tous';

    public string $etat = 'tous';

    public function mount(): void
    {
        if (! array_key_exists($this->onglet, $this->onglets())) {
            $this->onglet = 'utilisateurs';
        }
    }

    /** @return array<string, string> */
    private function onglets(): array
    {
        return ['utilisateurs' => 'Utilisateurs', 'profils' => 'Profils', 'delegations' => 'Délégations'];
    }

    public function render(): View
    {
        $utilisateurs = array_values(array_filter(
            DonneesDemoAcces::utilisateurs(),
            fn (array $u): bool => ($this->recherche === '' || mb_stripos($u['nom'], $this->recherche) !== false || mb_stripos($u['courriel'], $this->recherche) !== false)
                && ($this->profil === 'tous' || $u['profil'] === $this->profil)
                && ($this->etat === 'tous' || $u['etat']->value === $this->etat),
        ));

        return view('livewire.administration.acces.gestion-acces', [
            'onglets' => $this->onglets(),
            'utilisateurs' => $utilisateurs,
            'profils' => DonneesDemoAcces::listeProfils(),
            'delegations' => DonneesDemoAcces::delegations(),
            'optionsProfils' => ['tous' => 'Tous les profils'] + DonneesDemoAcces::profils(),
            'optionsEtats' => ['tous' => 'Tous les états'] + array_column(
                array_map(fn (EtatUtilisateur $e): array => [$e->value, $e->libelle()], EtatUtilisateur::cases()),
                1,
                0,
            ),
        ]);
    }
}
