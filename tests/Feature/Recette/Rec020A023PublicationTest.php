<?php

namespace Tests\Feature\Recette;

use App\Actions\Publication\DemanderCorrection;
use App\Actions\Publication\TraiterCorrection;
use App\Models\Document;
use App\Models\ResultatPublie;
use App\Support\Publication\ResultatsPublies;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PublieDesResultats;
use Tests\TestCase;

class Rec020A023PublicationTest extends TestCase
{
    use PublieDesResultats, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerPublication();
    }

    public function test_rec_020_seuls_les_resultats_publies_sont_diffuses(): void
    {
        $this->trimestreValide();
        $this->assertSame([[], [], []], [$this->lues($this->compteAma), $this->lues($this->parentAma), $this->lues($this->compteYao)]);

        $this->publier();

        $this->assertSame([['12,714'], ['12,714'], []], [$this->lues($this->compteAma), $this->lues($this->parentAma), $this->lues($this->compteYao)]);
    }

    public function test_rec_021_un_eleve_ne_voit_que_ses_resultats(): void
    {
        $this->trimestreValide();
        $this->publier();
        $this->publier(classe: $this->classeB);
        $deYao = ResultatPublie::where('inscription_id', $this->yao->id)->sole();

        $this->assertSame([['12,714'], ['9,857']], [$this->lues($this->compteAma), $this->lues($this->compteYao)]);
        $this->assertThrows(fn () => ResultatsPublies::lire($this->compteAma, $deYao->id), AuthorizationException::class);
    }

    public function test_rec_022_un_parent_ne_voit_que_ses_enfants_associes(): void
    {
        $this->trimestreValide();
        $this->publier();
        $this->publier(classe: $this->classeB);

        $this->assertSame(['12,714'], $this->lues($this->parentAma));
        $this->assertCount(0, ResultatsPublies::lister($this->parentAma, $this->yao->eleve));
        $this->ama->eleve->associationsParentales()->update(['statut' => 'terminee']);
        $this->assertSame([], $this->lues($this->parentAma));
    }

    /** CF-001 § 4.4 : demande, réponse, nouveau calcul, nouvelle version, familles prévenues. */
    public function test_rec_023_une_correction_apres_publication_garde_les_versions(): void
    {
        $examen = $this->trimestreValide();
        $this->publier();
        $presence = $this->presence($examen->epreuves()->where('matiere_id', $this->maths->id)->sole(), $this->ama);

        $demande = $this->fait(DemanderCorrection::class, $presence, '18', 'Total faux');
        $this->assertSame('14.00', $presence->note()->value('valeur'));
        $this->fait(TraiterCorrection::class, $demande, true);
        $this->erreurSur('classes', fn () => $this->publier());
        $this->officialiser($this->periode, null, 'Correction');
        $this->assertSame(['12,714'], $this->lues($this->compteAma));

        $this->publier();

        $this->assertSame(['15,000'], $this->lues($this->compteAma));
        $this->assertSame([['12,714', false], ['15,000', true]], ResultatPublie::orderBy('id')->get()->map(fn ($r) => [$r->contenu['moyenne'], $r->courant])->all());
        $this->assertSame([1, 2], Document::orderBy('id')->pluck('version')->all());
        $this->assertSame('14.00', $demande->fresh()->correctionNote->ancienne_valeur);
        $this->assertSame(['publication_resultat', 'resultat_modifie'], $this->recues($this->parentAma));
    }
}
