<?php

namespace App\Livewire\Administration\Configuration;

use App\Actions\Documents\EnregistrerModeleBulletin;
use App\Enums\TypeBloc;
use App\Enums\TypeDocument;
use App\Models\Matiere;
use App\Models\ModeleDocument;
use App\Support\Bulletins\ContenuBulletin;
use App\Support\Bulletins\ExempleBulletin;
use App\Support\Bulletins\MiseEnPage;
use App\Support\Bulletins\RenduBulletin;
use App\Support\Documents\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Éditeur du bulletin : blocs, colonnes, groupes de matières, mentions et apparence, avec l'aperçu à côté
 * (F-DOC-001, F-CFG-005, décision 0017). Rien n'est enregistré avant « Enregistrer », qui crée une nouvelle version.
 */
#[Title('Modèle du bulletin')]
class EditerBulletin extends Component
{
    /** Listes auxquelles l'école ajoute ou retire des lignes. */
    private const LISTES = ['groupes', 'seuils', 'rubriques', 'distinctions'];

    private const SANS_GROUPE = 'aucun';

    public string $onglet = 'blocs';

    public string $intitule = '';

    public string $fonction = '';

    public string $nom = '';

    /** @var array<string, mixed> présentation en cours de réglage ; toujours remise en ordre avant de servir */
    public array $mise = [];

    /** @var array<int, string> groupe de chaque matière, par clé de groupe */
    public array $groupeDe = [];

    public function mount(): void
    {
        $this->authorize('configuration.configurer_bulletins');
        $this->charger(ContenuBulletin::modele());
    }

    public function deplacerBloc(string $id, int $position): void
    {
        $this->deplacer('blocs', 'id', $id, $position);
    }

    public function deplacerColonne(string $cle, int $position): void
    {
        $this->deplacer('colonnes', 'cle', $cle, $position);
    }

    /** Même déplacement au clavier : un cran vers le haut (-1) ou vers le bas (1). */
    public function decaler(string $liste, int $rang, int $sens): void
    {
        $lignes = in_array($liste, ['blocs', 'colonnes'], true) ? $this->mise[$liste] : [];

        if (isset($lignes[$rang], $lignes[$rang + $sens])) {
            [$lignes[$rang], $lignes[$rang + $sens]] = [$lignes[$rang + $sens], $lignes[$rang]];
            $this->mise[$liste] = $lignes;
        }
    }

    public function ajouterTexte(): void
    {
        $this->mise['blocs'][] = ['id' => 't'.bin2hex(random_bytes(4)), 'type' => TypeBloc::Texte->value, 'largeur' => 12, 'visible' => true, 'titre' => '', 'texte' => 'Votre texte'];
    }

    public function retirerTexte(string $id): void
    {
        $this->mise['blocs'] = array_values(array_filter($this->mise['blocs'], fn (array $b): bool => $b['id'] !== $id || $b['type'] !== TypeBloc::Texte->value));
    }

    public function ajouterLigne(string $liste): void
    {
        if (in_array($liste, self::LISTES, true) && count($this->mise[$liste]) < 20) {
            $this->mise[$liste][] = $liste === 'seuils' ? ['minimum' => '', 'libelle' => '']
                : ['cle' => 'c'.bin2hex(random_bytes(4)), 'libelle' => '', ...($liste === 'groupes' ? ['matieres' => []] : [])];
        }
    }

    public function retirerLigne(string $liste, int $rang): void
    {
        if (in_array($liste, self::LISTES, true)) {
            unset($this->mise[$liste][$rang]);
            $this->mise[$liste] = array_values($this->mise[$liste]);
            $this->resetValidation();
        }
    }

    public function enregistrer(EnregistrerModeleBulletin $enregistrerModele): void
    {
        $this->authorize('configuration.configurer_bulletins');

        $modele = $enregistrerModele->executer(auth()->user(), [
            'intitule' => $this->intitule, 'signataire_fonction' => $this->fonction, 'signataire_nom' => $this->nom,
            'mise' => ['groupes' => $this->groupes()] + $this->mise,
        ]);
        $this->resetValidation();
        $this->charger($modele);
        session()->flash('statut', "Modèle enregistré (version {$modele->version}). Les bulletins déjà produits ne changent pas.");
    }

    /** Reprend une ancienne version dans l'éditeur ; elle ne sert qu'une fois enregistrée. */
    public function reprendre(int $id): void
    {
        $this->authorize('configuration.configurer_bulletins');
        $modele = $this->versions()->firstWhere('id', $id);

        if ($modele !== null) {
            $this->charger($modele);
            $this->resetValidation();
        }
    }

    public function telechargerApercu(): StreamedResponse
    {
        $this->authorize('configuration.configurer_bulletins');
        $pdf = Pdf::produire('documents.bulletin', RenduBulletin::donnees([$this->exemple()]), numeroter: false);

        return response()->streamDownload(fn () => print ($pdf), 'apercu-bulletin.pdf', ['Content-Type' => 'application/pdf']);
    }

    private function charger(?ModeleDocument $modele): void
    {
        $this->mise = $modele === null ? MiseEnPage::depart() : MiseEnPage::normaliser($modele->mise_en_page);
        $this->mise['couleur'] ??= '';
        $this->intitule = $modele->intitule ?? 'BULLETIN DE NOTES';
        $this->fonction = $modele === null ? 'Le Directeur' : (string) $modele->signataire_fonction;
        $this->nom = (string) $modele?->signataire_nom;
        $this->groupeDe = [];

        foreach ($this->matieres()->keys() as $id) {
            $this->groupeDe[$id] = array_find($this->mise['groupes'], fn (array $g): bool => in_array($id, $g['matieres'], true))['cle'] ?? self::SANS_GROUPE;
        }
    }

    private function deplacer(string $liste, string $cle, string $valeur, int $position): void
    {
        $lignes = $this->mise[$liste];
        $rang = array_find_key($lignes, fn (array $l): bool => $l[$cle] === $valeur);

        if ($rang !== null) {
            $ligne = array_splice($lignes, $rang, 1);
            array_splice($lignes, max(0, $position), 0, $ligne);
            $this->mise[$liste] = $lignes;
        }
    }

    /** @return list<array<string, mixed>> groupes avec leurs matières ; une matière désactivée garde le sien */
    private function groupes(): array
    {
        $affichees = array_keys($this->groupeDe);

        return array_map(fn (array $g): array => [...$g, 'matieres' => [
            ...array_values(array_diff($g['matieres'] ?? [], $affichees)), ...array_keys($this->groupeDe, $g['cle'], true),
        ]], $this->mise['groupes']);
    }

    /** @return array<string, mixed> */
    private function exemple(): array
    {
        return ExempleBulletin::contenu(MiseEnPage::normaliser(['groupes' => $this->groupes()] + $this->mise), ['intitule' => $this->intitule, 'fonction' => $this->fonction, 'nom' => $this->nom]);
    }

    /** @return Collection<int, string> */
    private function matieres(): Collection
    {
        return Matiere::query()->where('actif', true)->orderBy('libelle')->pluck('libelle', 'id');
    }

    /** @return Collection<int, ModeleDocument> */
    private function versions(): Collection
    {
        return ModeleDocument::query()->where('type', TypeDocument::Bulletin)->whereNotNull('mise_en_page')->orderByDesc('version')->limit(10)->get();
    }

    public function render(): View
    {
        return view('livewire.administration.configuration.editer-bulletin', [
            'onglets' => ['blocs' => 'Blocs', 'tableau' => 'Tableau', 'matieres' => 'Matières', 'mentions' => 'Mentions', 'apparence' => 'Apparence', 'versions' => 'Versions'],
            'matieres' => $this->matieres(),
            'versions' => $this->versions(),
            'optionsGroupes' => [self::SANS_GROUPE => 'Sans groupe'] + array_column($this->mise['groupes'], 'libelle', 'cle'),
            'apercu' => view('documents.bulletin', RenduBulletin::donnees([$this->exemple()], ecran: true))->render(),
        ]);
    }
}
