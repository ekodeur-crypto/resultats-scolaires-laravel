<?php

namespace App\Livewire\Administration\Configuration;

use App\Actions\Configuration\ModifierIdentite;
use App\Actions\Configuration\PreparerParametresCalcul;
use App\Actions\Configuration\PreparerParametresNotation;
use App\Actions\Configuration\ValiderParametres;
use App\Actions\Notifications\ReglerNotification;
use App\Enums\ActionHorsBareme;
use App\Enums\Canal;
use App\Enums\Declencheur;
use App\Enums\Destinataire;
use App\Enums\MethodeGenerale;
use App\Enums\MethodeMoyenne;
use App\Enums\ModePresentation;
use App\Enums\NumerotationRang;
use App\Enums\RegleStatut;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\Etablissement;
use App\Models\ParametreNotification;
use App\Models\ParametresCalcul;
use App\Models\ParametresNotation;
use App\Support\Bulletins\ContenuBulletin;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Configuration : identité, calcul, bulletin, notifications (F-CFG-001 à 004, F-COM-004, RB-CFG-002).
 * Les règles préparées sont validées pour entrer en vigueur ; les examens ouverts gardent leur copie.
 */
#[Title('Configuration')]
class GestionConfiguration extends Component
{
    use AnneeDeTravail;

    #[Url(as: 'onglet')]
    public string $onglet = 'etablissement';

    /** @var array<string, string> */
    public array $etablissement = [];

    /** @var array<string, string> */
    public array $calcul = [];

    /** @var array<string, array{eleve: bool, parent: bool}> */
    public array $notifications = [];

    public function mount(): void
    {
        if (! array_key_exists($this->onglet, $this->onglets())) {
            $this->onglet = 'etablissement';
        }

        $this->charger();
    }

    public function enregistrerEtablissement(ModifierIdentite $identite): void
    {
        $this->authorize('configuration.modifier_identite');
        $this->executerOperation(fn () => $identite->executer(auth()->user(), [
            'nom' => $this->etablissement['nom'] ?? '',
            'sigle' => ($this->etablissement['sigle'] ?? '') === '' ? null : $this->etablissement['sigle'],
            'adresse' => ($this->etablissement['adresse'] ?? '') === '' ? null : $this->etablissement['adresse'],
            'telephone' => ($this->etablissement['telephone'] ?? '') === '' ? null : $this->etablissement['telephone'],
            'courriel' => ($this->etablissement['courriel'] ?? '') === '' ? null : $this->etablissement['courriel'],
            'chef_etablissement' => ($this->etablissement['chef'] ?? '') === '' ? null : $this->etablissement['chef'],
        ]));

        session()->flash('statut', 'Informations enregistrées.');
    }

    public function enregistrerCalcul(PreparerParametresCalcul $calcul, PreparerParametresNotation $notation, ValiderParametres $valider): void
    {
        $this->authorize('configuration.configurer_calcul');

        $this->executerOperation(fn () => DB::transaction(function () use ($calcul, $notation, $valider): void {
            $valider->executer(auth()->user(), $calcul->executer(auth()->user(), [
                'methode_moyenne_matiere' => $this->calcul['methode_moyenne_matiere'] ?? '',
                'methode_moyenne_generale' => $this->calcul['methode_moyenne_generale'] ?? '',
                'mode_presentation' => $this->calcul['mode_presentation'] ?? '',
                'nombre_decimales' => (int) ($this->calcul['nombre_decimales'] ?? 2),
                'numerotation_ex_aequo' => $this->calcul['numerotation_ex_aequo'] ?? '',
                'criteres' => [],
            ]));
            $valider->executer(auth()->user(), $notation->executer(auth()->user(), [
                'base_commune' => $this->calcul['base_commune'] ?? '',
                'regle_absence_justifiee' => $this->calcul['regle_absence_justifiee'] ?? '',
                'regle_absence_injustifiee' => $this->calcul['regle_absence_injustifiee'] ?? '',
                'regle_dispense' => $this->calcul['regle_dispense'] ?? '',
                'regle_non_evalue' => $this->calcul['regle_non_evalue'] ?? '',
                'note_hors_bareme' => $this->calcul['note_hors_bareme'] ?? '',
            ]));
        }));

        session()->flash('statut', 'Règles de calcul enregistrées.');
        $this->charger();
    }

    public function enregistrerNotifications(ReglerNotification $regler): void
    {
        $this->authorize('notifications.configurer');
        $this->validate(['notifications.*.*' => ['boolean']]);

        $this->executerOperation(function () use ($regler): void {
            foreach (Declencheur::cases() as $declencheur) {
                foreach ([Destinataire::Eleve, Destinataire::Parent] as $destinataire) {
                    $regler->executer(
                        auth()->user(),
                        $declencheur,
                        $destinataire,
                        (bool) ($this->notifications[$declencheur->value][$destinataire->value] ?? false),
                        Canal::Interne,
                    );
                }
            }
        });

        session()->flash('statut', 'Notifications enregistrées.');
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
            'optionsCalcul' => $this->optionsCalcul(),
            'modeleBulletin' => ContenuBulletin::modele(),
            'declencheurs' => collect(Declencheur::cases())->mapWithKeys(fn (Declencheur $d): array => [$d->value => $d->libelle()])->all(),
        ]);
    }

    private function charger(): void
    {
        $fiche = Etablissement::query()->first();
        $this->etablissement = [
            'nom' => $fiche?->nom ?? '',
            'sigle' => $fiche?->sigle ?? '',
            'adresse' => $fiche?->adresse ?? '',
            'telephone' => $fiche?->telephone ?? '',
            'courriel' => $fiche?->courriel ?? '',
            'chef' => $fiche?->chef_etablissement ?? '',
        ];

        $calcul = ParametresCalcul::query()->where('est_courante', true)->first() ?? ParametresCalcul::query()->latest('version')->first();
        $notation = ParametresNotation::query()->where('est_courante', true)->first() ?? ParametresNotation::query()->latest('version')->first();

        $this->calcul = [
            'methode_moyenne_matiere' => $calcul?->methode_moyenne_matiere->value ?? MethodeMoyenne::Ponderee->value,
            'methode_moyenne_generale' => $calcul?->methode_moyenne_generale->value ?? MethodeGenerale::ParMatiere->value,
            'mode_presentation' => $calcul?->mode_presentation->value ?? ModePresentation::Arrondi->value,
            'nombre_decimales' => (string) ($calcul?->nombre_decimales ?? 2),
            'numerotation_ex_aequo' => $calcul?->numerotation_ex_aequo->value ?? NumerotationRang::Standard->value,
            'base_commune' => $notation?->base_commune !== null ? str_replace('.', ',', (string) $notation->base_commune) : '20',
            'regle_absence_justifiee' => $notation?->regle_absence_justifiee->value ?? RegleStatut::ExclureDuCalcul->value,
            'regle_absence_injustifiee' => $notation?->regle_absence_injustifiee->value ?? RegleStatut::Bloquer->value,
            'regle_dispense' => $notation?->regle_dispense->value ?? RegleStatut::ExclureDuCalcul->value,
            'regle_non_evalue' => $notation?->regle_non_evalue->value ?? RegleStatut::Bloquer->value,
            'note_hors_bareme' => $notation?->note_hors_bareme->value ?? ActionHorsBareme::Refuser->value,
        ];

        $reglages = ParametreNotification::query()->where('canal', Canal::Interne)->get()
            ->groupBy(fn (ParametreNotification $p): string => $p->declencheur->value);

        foreach (Declencheur::cases() as $declencheur) {
            $lignes = $reglages->get($declencheur->value, collect());
            $this->notifications[$declencheur->value] = [
                'eleve' => (bool) $lignes->firstWhere('destinataire', Destinataire::Eleve)?->actif,
                'parent' => (bool) $lignes->firstWhere('destinataire', Destinataire::Parent)?->actif,
            ];
        }
    }

    /** @return array<string, array<string, string>> */
    private function optionsCalcul(): array
    {
        $enum = fn (array $cas): array => collect($cas)->mapWithKeys(fn ($c): array => [$c->value => $c->libelle()])->all();

        return [
            'methode_moyenne_matiere' => $enum(MethodeMoyenne::cases()),
            'methode_moyenne_generale' => $enum(MethodeGenerale::cases()),
            'mode_presentation' => $enum(ModePresentation::cases()),
            'numerotation_ex_aequo' => $enum(NumerotationRang::cases()),
            'regle_absence_justifiee' => $enum(RegleStatut::cases()),
            'regle_absence_injustifiee' => $enum(RegleStatut::cases()),
            'regle_dispense' => $enum(RegleStatut::cases()),
            'regle_non_evalue' => $enum(RegleStatut::cases()),
            'note_hors_bareme' => $enum(ActionHorsBareme::cases()),
        ];
    }

    /** @return array<string, string> */
    private function onglets(): array
    {
        return ['etablissement' => 'Établissement', 'calcul' => 'Calcul', 'bulletin' => 'Bulletin', 'notifications' => 'Notifications'];
    }
}
