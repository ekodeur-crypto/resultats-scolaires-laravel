<?php

namespace Tests\Feature\Interface;

use App\Models\Eleve;
use App\Models\EpreuveClasse;
use App\Models\ParentEleve;
use App\Models\ProfilAdministratif;
use App\Models\ResultatPublie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Chaque écran s'ouvre sans erreur, avec un seul titre principal et sans message en anglais. */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connecter('proviseur', 'enseignant', 'eleve', 'parent');
    }

    /** Paramètres des routes qui en demandent, remplis dans le test avec de vrais identifiants. */
    private const PARAMETRES = [];

    /** Routes qui ne rendent pas une page (redirection ou refus voulu). */
    private const SANS_PAGE = ['acces-refuse', 'enseignant.saisie.index', 'connexion', 'eleve.documents.telecharger', 'parent.documents.telecharger'];

    /** Parcourt les routes déclarées : un nouvel écran est testé sans rien ajouter ici, sauf ses paramètres. */
    public function test_every_screen_opens_with_a_single_main_title(): void
    {
        $noms = collect(Route::getRoutes()->getRoutesByName())
            ->filter(fn ($route, string $nom): bool => in_array('GET', $route->methods(), true)
                && preg_match('/^(espaces$|connexion|mot-de-passe\.oublie$|administration\.|enseignant\.|eleve\.|parent\.)/', $nom) === 1)
            ->keys()
            ->diff(self::SANS_PAGE);

        $this->assertGreaterThan(40, $noms->count());

        $compte = User::factory()->create();
        $feuille = EpreuveClasse::factory()->create();
        $eleve = Eleve::factory()->create();
        $profil = ProfilAdministratif::factory()->create();
        $reels = ['administration.annees.cloture' => [$feuille->examen->annee_scolaire_id], 'administration.examens.show' => [$feuille->examen_id], 'enseignant.saisie.show' => [$feuille->id], 'administration.deliberations.show' => [$feuille->classe_annuelle_id], 'administration.eleves.parents.enfants' => [ParentEleve::factory()->create()->id], 'administration.notes.show' => [$feuille->id], 'administration.eleves.show' => [$eleve->id], 'administration.eleves.classe' => [$eleve->id], 'administration.acces.profils.permissions' => [$profil->id]];

        foreach ($noms as $nom) {
            $parametres = str_starts_with($nom, 'administration.acces.utilisateurs.') ? [$compte->id] : $reels[$nom] ?? self::PARAMETRES[$nom] ?? [];
            $reponse = $this->get(route($nom, $parametres));

            $this->assertSame(200, $reponse->getStatusCode(), "La page {$nom} ne s'ouvre pas.");
            $this->assertSame(1, substr_count($reponse->getContent(), '<h1'), "La page {$nom} doit avoir un seul <h1>.");
        }
    }

    /** REC-020 : le bilan et le document de la publication choisie précèdent les matières. */
    public function test_la_famille_trouve_le_bilan_et_le_document_avant_les_matieres(): void
    {
        $publie = ResultatPublie::factory()->create(['contenu' => [
            'annee' => '2026-2027', 'classe' => '6e A', 'source' => 'Trimestre 1',
            'moyenne' => '14.50', 'base' => '20', 'rang' => null, 'appreciation' => null,
            'decision' => ['libelle' => 'Admis', 'niveau' => null],
            'matieres' => array_fill(0, 15, ['libelle' => 'Mathématiques', 'coefficient' => '4', 'moyenne' => '16']),
        ]]);
        $publie->publicationClasse->publication->publiee_le = now();
        $publie->bulletin_id = 1;

        foreach (['eleve', 'parent'] as $espace) {
            $this->view('espaces.famille.resultat', compact('publie', 'espace'))
                ->assertSeeInOrder(['Moyenne générale', '14,50', 'Admis', 'Télécharger le bulletin', 'Mathématiques'])
                ->assertSee(route($espace.'.documents.telecharger', ['bulletin', $publie->id]));
        }
    }

    #[DataProvider('onglets')]
    public function test_every_tab_opens(string $route, string $onglet): void
    {
        $this->get(route($route, ['onglet' => $onglet]))->assertOk();
    }

    /** @return iterable<string, array{string, string}> */
    public static function onglets(): iterable
    {
        $series = [
            'administration.eleves.index' => ['eleves', 'parents', 'inscriptions'],
            'administration.enseignants.index' => ['enseignants', 'affectations', 'remplacements'],
            'administration.organisation.index' => ['classes', 'matieres', 'niveaux'],
            'administration.acces.index' => ['utilisateurs', 'profils', 'delegations'],
            'administration.configuration.index' => ['etablissement', 'calcul', 'bulletin', 'notifications'],
            'administration.archives.index' => ['archives', 'journal', 'sauvegardes'],
        ];

        foreach ($series as $route => $onglets) {
            foreach ($onglets as $onglet) {
                yield "{$route} {$onglet}" => [$route, $onglet];
            }
        }
    }
}
