<?php

namespace Tests\Feature\Interface;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** La page /documentation : chaque compte lit les guides de ses espaces, et rien d'autre (SEC-001, SEC-002). */
class DocumentationPagesTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['fonctionnement', 'etapes', 'administration', 'enseignant', 'eleve', 'parent', 'technique', 'sauvegardes'];

    /** @param list<string> $permises */
    #[DataProvider('profils')]
    public function test_chaque_profil_ne_lit_que_ses_guides(string $role, array $permises): void
    {
        $this->connecter($role);

        foreach (self::PAGES as $page) {
            $reponse = $this->get(route('documentation.page', $page));
            $reponse->assertStatus(in_array($page, $permises, true) ? 200 : 403);

            if ($reponse->isOk()) {
                $this->assertSame(1, substr_count($reponse->getContent(), '<h1'), "Le guide {$page} doit avoir un seul <h1>.");
                foreach (array_diff(self::PAGES, $permises) as $interdite) {
                    $reponse->assertDontSee(route('documentation.page', $interdite).'"', false);
                }
            }
        }
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function profils(): iterable
    {
        yield 'proviseur' => ['proviseur', self::PAGES];
        yield 'administrateur délégué' => ['administrateur_delegue', ['fonctionnement', 'etapes', 'administration', 'enseignant', 'eleve', 'parent']];
        yield 'enseignant' => ['enseignant', ['fonctionnement', 'etapes', 'enseignant']];
        yield 'élève' => ['eleve', ['fonctionnement', 'eleve']];
        yield 'parent' => ['parent', ['fonctionnement', 'parent']];
    }

    public function test_un_visiteur_ou_un_compte_sans_profil_ne_lit_rien(): void
    {
        $this->get(route('documentation.page', 'fonctionnement'))->assertRedirect(route('connexion'));

        $this->actingAs(User::factory()->create());
        $this->get(route('documentation.index'))->assertForbidden();
        $this->get(route('documentation.page', 'fonctionnement'))->assertForbidden();
    }

    public function test_une_page_inconnue_n_existe_pas(): void
    {
        $this->connecter('proviseur');

        $this->get('/documentation/inconnue')->assertNotFound();
        $this->get('/documentation/..%2F..%2F.env')->assertNotFound();
    }

    public function test_les_schemas_les_tableaux_et_les_liens_sont_mis_en_forme(): void
    {
        $this->connecter('proviseur');

        $this->get(route('documentation.page', 'etapes'))
            ->assertSee('<ol class="doc-etapes">', false)
            ->assertSee('id="4-saisir-et-valider-les-notes"', false)
            ->assertDontSee('language-etapes');
        $this->get(route('documentation.page', 'technique'))
            ->assertSee('class="doc-tableau"', false)
            ->assertSee('href="'.route('documentation.page', 'sauvegardes').'"', false)
            ->assertDontSee('href="restauration.md"', false);
    }

    public function test_la_recherche_ignore_les_accents_et_se_limite_aux_guides_permis(): void
    {
        $this->connecter('parent');

        $this->get(route('documentation.index'))->assertRedirect(route('documentation.page', 'fonctionnement'));
        $this->get(route('documentation.index', ['q' => 'RESULTATS publies']))->assertOk()
            ->assertSee(route('documentation.page', 'parent').'#', false)
            ->assertDontSee(route('documentation.page', 'administration'), false);
        $this->get(route('documentation.index', ['q' => 'SAUVEGARDE_CLE']))->assertOk()->assertSee('Aucun résultat');
        $this->get(route('documentation.index', ['q' => '<script>alert(1)</script>']))->assertOk()->assertDontSee('<script>alert(1)', false);
    }

    public function test_les_menus_n_affichent_plus_la_documentation(): void
    {
        $this->connecter('proviseur', 'enseignant', 'eleve', 'parent');

        $this->get(route('espaces'))->assertDontSee(route('documentation.index'), false);
        $this->get(route('administration.accueil'))->assertDontSee(route('documentation.index'), false);
        $this->get(route('enseignant.classes.index'))->assertDontSee(route('documentation.index'), false);
        $this->get(route('eleve.accueil'))->assertDontSee(route('documentation.index'), false);
        $this->get(route('parent.enfants'))->assertDontSee(route('documentation.index'), false);

        $this->get(route('documentation.index'))->assertRedirect(route('documentation.page', 'fonctionnement'));
    }
}
