<?php

namespace Tests\Feature\Autorisations;

use App\Actions\Publication\ChangerEtatPublication;
use App\Actions\Publication\PreparerPublication;
use App\Actions\Publication\PublierResultats;
use App\Actions\Publication\TelechargerBulletinPublie;
use App\Actions\Publication\TelechargerRelevePublie;
use App\Enums\EtatPublication;
use App\Models\Publication;
use App\Models\ResultatPublie;
use App\Support\Autorisation\Cible;
use App\Support\Publication\ResultatsPublies;
use Database\Seeders\ModeleBulletinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PublieDesResultats;
use Tests\TestCase;

class Aut003A006PublicationTest extends TestCase
{
    use PublieDesResultats, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerPublication();
        $this->trimestreValide();
    }

    public function test_aut_003_un_enseignant_ne_publie_pas(): void
    {
        $enseignant = $this->enseignantDe($this->classeA, $this->maths);
        $this->interdit($enseignant, PublierResultats::class, $this->periode, [$this->classeA->id]);
        $this->interdit($enseignant, PreparerPublication::class, $this->periode, [$this->classeA->id]);
        $this->assertSame(0, Publication::count());

        $publiee = $this->classePubliee($this->publier());
        $this->interdit($enseignant, ChangerEtatPublication::class, $publiee, EtatPublication::Suspendue, 'Erreur');
        // Il voit que sa classe est publiée, pas les notes des autres matières.
        $this->assertSame(1, ResultatsPublies::historique($enseignant)->count());
        $this->assertSame([], $this->lues($enseignant));
    }

    public function test_un_delegue_ne_publie_que_sa_classe(): void
    {
        $delegue = $this->delegue(Cible::sur($this->classeA), 'publications.publier', 'publications.consulter');
        app(PublierResultats::class)->executer($delegue, $this->periode, [$this->classeA->id]);
        $this->interdit($delegue, PublierResultats::class, $this->periode, [$this->classeA->id, $this->classeB->id]);
        $deB = $this->classePubliee($this->publier(classe: $this->classeB));

        $this->interdit($delegue, ChangerEtatPublication::class, $deB, EtatPublication::Suspendue, 'Erreur');
        $this->interdit($delegue, ChangerEtatPublication::class, Publication::first()->classes()->sole(), EtatPublication::Suspendue, 'Erreur');
        $this->assertSame([$this->classeA->id], ResultatsPublies::historique($delegue)->pluck('classe_annuelle_id')->all());
    }

    public function test_aut_004_a_006_le_releve_ne_s_ouvre_que_pour_la_famille(): void
    {
        $publiee = $this->classePubliee($this->publier());
        $id = ResultatPublie::sole()->id;

        foreach ([$this->compteAma, $this->parentAma] as $compte) {
            $this->assertStringStartsWith('%PDF-', app(TelechargerRelevePublie::class)->executer($compte, $id)->contenu);
        }

        foreach ([$this->compteYao, $this->parentDe($this->yao)] as $compte) {
            $this->interdit($compte, TelechargerRelevePublie::class, $id);
        }

        $this->fait(ChangerEtatPublication::class, $publiee, EtatPublication::Retiree, 'Erreur');
        $this->interdit($this->compteAma, TelechargerRelevePublie::class, $id);
    }

    public function test_un_compte_coupe_ne_lit_plus_rien(): void
    {
        $this->publier();
        $this->compteAma->forceFill(['statut' => 'suspendu'])->save();
        $this->assertSame([], $this->lues($this->compteAma));
    }

    /** AUT-003 à 006 rejoués sur le bulletin : chacun le sien, et rien de ce que l'école n'a pas publié (décision 0017). */
    public function test_le_bulletin_publie_ne_montre_que_ce_qui_est_publie(): void
    {
        $this->seed(ModeleBulletinSeeder::class);
        $publication = $this->publier(options: ['avec_rang' => false]);
        $publie = $this->classePubliee($publication)->resultats()->sole();

        foreach ([$this->compteAma, $this->parentAma] as $compte) {
            $this->assertStringStartsWith('%PDF-', app(TelechargerBulletinPublie::class)->executer($compte, $publie->id)->contenu);
        }

        $this->assertThrows(fn () => app(TelechargerBulletinPublie::class)->executer($this->compteYao, $publie->id));

        $contenu = $publie->bulletin->donnees();
        $contenu['periodes'] = [['periode_id' => 999, 'libelle' => 'Trimestre 0', 'moyenne' => '12,00', 'rang' => '1er']];
        $contenu['annuelle'] = ['moyenne' => '12,00', 'rang' => '1er'];
        $contenu['decision'] = 'Admis';
        $lu = TelechargerBulletinPublie::publiable($publie, $contenu);

        $this->assertNotNull($contenu['rang']);
        $this->assertSame([[], null, null, null, [null]], [$lu['periodes'], $lu['annuelle'], $lu['decision'], $lu['rang'], array_unique(array_column($lu['groupes'][0]['lignes'], 'rang'))]);
    }
}
