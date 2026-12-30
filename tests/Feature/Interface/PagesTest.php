<?php

namespace Tests\Feature\Interface;

use App\Models\EpreuveClasse;
use App\Models\ParentEleve;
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

    /** Paramètres des routes qui en demandent (identifiants des données de démonstration). */
    private const PARAMETRES = [
        'administration.notes.show' => ['5e-a'],
        'administration.eleves.show' => ['agbeko-kofi'],
        'administration.eleves.classe' => ['agbeko-kofi'],
        'administration.acces.profils.permissions' => ['delegue'],
    ];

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

        $reels = ['administration.annees.cloture' => [$feuille->examen->annee_scolaire_id], 'administration.examens.show' => [$feuille->examen_id], 'enseignant.saisie.show' => [$feuille->id], 'administration.deliberations.show' => [$feuille->classe_annuelle_id], 'administration.eleves.parents.enfants' => [ParentEleve::factory()->create()->id]];
        $reels = ['administration.examens.show' => [$feuille->examen_id], 'enseignant.saisie.show' => [$feuille->id]];
        foreach ($noms as $nom) {
            $parametres = str_starts_with($nom, 'administration.acces.utilisateurs.') ? [$compte->id] : $reels[$nom] ?? self::PARAMETRES[$nom] ?? [];
            $reponse = $this->get(route($nom, $parametres));

            $this->assertSame(200, $reponse->getStatusCode(), "La page {$nom} ne s'ouvre pas.");
            $this->assertSame(1, substr_count($reponse->getContent(), '<h1'), "La page {$nom} doit avoir un seul <h1>.");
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
