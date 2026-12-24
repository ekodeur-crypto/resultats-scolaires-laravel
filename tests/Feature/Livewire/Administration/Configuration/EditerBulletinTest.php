<?php

namespace Tests\Feature\Livewire\Administration\Configuration;

use App\Livewire\Administration\Configuration\EditerBulletin;
use App\Models\Matiere;
use App\Support\Bulletins\ContenuBulletin;
use Database\Seeders\ModeleBulletinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Éditeur du bulletin : l'école règle son modèle elle-même, rien n'est figé dans le code (F-DOC-001, F-CFG-005, décision 0017). */
class EditerBulletinTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connecter('proviseur');
        $this->seed(ModeleBulletinSeeder::class);
    }

    public function test_les_reglages_se_voient_dans_l_apercu_puis_s_enregistrent(): void
    {
        $maths = Matiere::factory()->create(['libelle' => 'Maths']);
        $editeur = Livewire::test(EditerBulletin::class)
            ->set('intitule', 'BULLETIN DU TRIMESTRE')
            ->set("groupeDe.{$maths->id}", 'g1')
            ->set('mise.groupes.0.libelle', 'Sciences')
            ->call('deplacerBloc', 'moyenne', 0)
            ->call('ajouterTexte')
            ->assertSee('BULLETIN DU TRIMESTRE');

        $this->assertSame(1, ContenuBulletin::modele()->version, 'Rien ne change avant « Enregistrer ».');
        $editeur->call('enregistrer')->assertHasNoErrors();
        $modele = ContenuBulletin::modele();

        $this->assertSame([2, 'BULLETIN DU TRIMESTRE'], [$modele->version, $modele->intitule]);
        $this->assertSame(['Sciences', [$maths->id]], [$modele->mise_en_page['groupes'][0]['libelle'], $modele->mise_en_page['groupes'][0]['matieres']]);
        $this->assertSame(['moyenne', 'texte'], [$modele->mise_en_page['blocs'][0]['type'], array_last($modele->mise_en_page['blocs'])['type']]);
    }

    public function test_une_ancienne_version_se_reprend(): void
    {
        $premier = ContenuBulletin::modele();

        Livewire::test(EditerBulletin::class)->set('intitule', 'Autre titre')->call('enregistrer')
            ->call('reprendre', $premier->id)->assertSet('intitule', 'BULLETIN DE NOTES')
            ->call('enregistrer');

        $this->assertSame([3, 'BULLETIN DE NOTES'], [ContenuBulletin::modele()->version, ContenuBulletin::modele()->intitule]);
    }

    public function test_une_erreur_s_affiche_et_rien_ne_s_enregistre(): void
    {
        Livewire::test(EditerBulletin::class)->call('ajouterLigne', 'seuils')->set('mise.seuils.0.minimum', '25')
            ->call('enregistrer')->assertHasErrors(['mise.seuils.0.minimum'])->assertSee('Indiquez une moyenne entre 0 et 20');

        $this->assertSame(1, ContenuBulletin::modele()->version);
    }

    public function test_l_apercu_se_telecharge_et_un_texte_ne_devient_jamais_du_code(): void
    {
        Livewire::test(EditerBulletin::class)->set('intitule', '<script>alert(1)</script>')
            ->assertDontSeeHtml('<script>alert(1)</script>')
            ->call('telechargerApercu')->assertFileDownloaded('apercu-bulletin.pdf');
    }
}
