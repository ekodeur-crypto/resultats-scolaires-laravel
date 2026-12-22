<?php

namespace App\Livewire\Administration\Configuration;

use App\Support\DonneesDemoConfiguration;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Configuration de l'établissement : identité, calcul, bulletin, notifications, en quatre onglets
 * (maquettes « Configuration · Établissement », « Calcul », « Bulletin », « Notifications »).
 * MAQUETTE : rien n'est enregistré. L'onglet est dans l'adresse (?onglet=calcul).
 *
 * Les règles de calcul s'appliquent aux nouveaux examens ; les examens ouverts conservent leur configuration
 * (RB-CFG-002). Les notifications ne contiennent jamais les notes : elles invitent à consulter l'application.
 * Les règles institutionnelles sont des paramètres, jamais des constantes (règles § 1).
 *
 * À faire au lot 1 : $this->authorize() dans chaque action (SEC-002), Actions en transaction, audit de
 * l'ancienne et de la nouvelle valeur (RB-AUD-002).
 */
#[Title('Configuration')]
class GestionConfiguration extends Component
{
    #[Url(as: 'onglet')]
    public string $onglet = 'etablissement';

    /** @var array<string, string> */
    public array $etablissement = [];

    /** @var array<string, string> */
    public array $calcul = [];

    /** @var array<string, bool> */
    public array $contenu = [];

    public string $intitule = 'Bulletin de notes';

    public string $signataire = 'Le Proviseur';

    /** @var array<string, array{eleve: bool, parent: bool, courriel: bool}> */
    public array $notifications = [];

    public function mount(): void
    {
        if (! array_key_exists($this->onglet, $this->onglets())) {
            $this->onglet = 'etablissement';
        }

        $this->etablissement = DonneesDemoConfiguration::etablissement();
        $this->calcul = DonneesDemoConfiguration::calcul();

        foreach (DonneesDemoConfiguration::contenuBulletin() as $cle => $ligne) {
            $this->contenu[$cle] = $ligne['actif'];
        }

        foreach (DonneesDemoConfiguration::notifications() as $cle => $ligne) {
            $this->notifications[$cle] = ['eleve' => $ligne['eleve'], 'parent' => $ligne['parent'], 'courriel' => $ligne['courriel']];
        }
    }

    /** @return array<string, string> */
    private function onglets(): array
    {
        return ['etablissement' => 'Établissement', 'calcul' => 'Calcul', 'bulletin' => 'Bulletin', 'notifications' => 'Notifications'];
    }

    public function enregistrerEtablissement(): void
    {
        $this->authorize('configuration.modifier_identite');

        $this->validate([
            'etablissement.nom' => ['required', 'string', 'max:160'],
            'etablissement.sigle' => ['required', 'string', 'max:20'],
            'etablissement.adresse' => ['required', 'string', 'max:200'],
            'etablissement.telephone' => ['nullable', 'regex:/^\+?[0-9 ]{8,16}$/'],
            'etablissement.courriel' => ['required', 'email:rfc', 'max:190'],
            'etablissement.chef' => ['required', 'string', 'max:120'],
        ], [
            'etablissement.nom.required' => 'Indiquez le nom de l’établissement.',
            'etablissement.sigle.required' => 'Indiquez le sigle.',
            'etablissement.adresse.required' => 'Indiquez l’adresse.',
            'etablissement.telephone.regex' => 'Le téléphone s’écrit comme +228 22 00 00 00.',
            'etablissement.courriel.required' => 'Indiquez le courriel de contact.',
            'etablissement.courriel.email' => 'Ce courriel n’est pas valide.',
            'etablissement.chef.required' => 'Indiquez le chef d’établissement.',
        ]);

        $this->enregistre('Informations enregistrées');
    }

    public function enregistrerCalcul(): void
    {
        $this->authorize('configuration.configurer_calcul');

        $regles = [];
        foreach (DonneesDemoConfiguration::optionsCalcul() as $champ => $options) {
            $regles['calcul.'.$champ] = ['required', 'in:'.implode(',', array_keys($options))];
        }

        $this->validate($regles, ['calcul.*.in' => 'Choisissez une valeur proposée.', 'calcul.*.required' => 'Ce choix est obligatoire.']);

        $this->enregistre('Règles de calcul enregistrées');
    }

    public function enregistrerBulletin(): void
    {
        $this->authorize('configuration.configurer_bulletins');

        $this->validate([
            'intitule' => ['required', 'string', 'max:120'],
            'signataire' => ['required', 'string', 'max:120'],
            'contenu.*' => ['boolean'],
        ], [
            'intitule.required' => 'Indiquez l’intitulé du document.',
            'signataire.required' => 'Indiquez le signataire.',
        ]);

        $this->contenu = array_intersect_key($this->contenu, DonneesDemoConfiguration::contenuBulletin());

        $this->enregistre('Modèle du bulletin enregistré');
    }

    public function enregistrerNotifications(): void
    {
        $this->authorize('notifications.configurer');

        $this->validate(['notifications.*.*' => ['boolean']]);

        $this->notifications = array_intersect_key($this->notifications, DonneesDemoConfiguration::notifications());

        $this->enregistre('Notifications enregistrées');
    }

    private function enregistre(string $message): void
    {
        // TODO lot 1 : Action d'enregistrement (transaction, audit ancienne/nouvelle valeur) ; sans effet sur les résultats déjà calculés.
        session()->flash('statut', $message.' (maquette : rien n’est enregistré).');
    }

    public function render(): View
    {
        return view('livewire.administration.configuration.gestion-configuration', [
            'onglets' => $this->onglets(),
            'sousTitres' => [
                'etablissement' => 'Informations de l’établissement',
                'calcul' => 'Règles de calcul',
                'bulletin' => 'Modèle du bulletin',
                'notifications' => 'Notifications automatiques',
            ],
            'optionsCalcul' => DonneesDemoConfiguration::optionsCalcul(),
            'libellesContenu' => array_map(fn (array $l): string => $l['libelle'], DonneesDemoConfiguration::contenuBulletin()),
            'declencheurs' => array_map(fn (array $l): string => $l['libelle'], DonneesDemoConfiguration::notifications()),
        ]);
    }
}
