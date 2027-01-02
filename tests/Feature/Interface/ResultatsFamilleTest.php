<?php

namespace Tests\Feature\Interface;

use App\Models\AssociationParentale;
use App\Models\Document;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\ParentEleve;
use App\Models\Resultat;
use App\Models\ResultatPublie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** REC-021, REC-022 : identifier la publication et son document, même si plusieurs périodes portent le même nom. */
class ResultatsFamilleTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_eleve_retrouve_le_releve_de_l_annee_choisie_avant_les_matieres(): void
    {
        $eleve = Eleve::factory()->create(['user_id' => $this->connecter('eleve')->id]);
        $choisi = $this->publier($eleve, '2025-2026');
        $recent = $this->publier($eleve, '2026-2027');

        $this->get(route('eleve.accueil'))
            ->assertOk()
            ->assertSee(route('eleve.documents.telecharger', ['releve', $recent->id]))
            ->assertSee(route('eleve.resultats.index', ['resultat' => $recent->id]));

        $this->get(route('eleve.resultats.index', ['resultat' => $choisi->id]))
            ->assertOk()
            ->assertSeeInOrder([$eleve->nomComplet(), '2025-2026', 'Moyenne générale', 'Télécharger le relevé', 'Mathématiques'])
            ->assertSee('Trimestre 1 · 2026-2027')
            ->assertSee(route('eleve.documents.telecharger', ['releve', $choisi->id]))
            ->assertDontSee(route('eleve.documents.telecharger', ['releve', $recent->id]));

        $this->get(route('eleve.resultats.bulletin', ['resultat' => $choisi->id]))
            ->assertOk()
            ->assertSee(route('eleve.resultats.index', ['resultat' => $choisi->id]))
            ->assertSee(route('eleve.documents.telecharger', ['releve', $choisi->id]));
    }

    public function test_le_parent_retrouve_l_enfant_et_la_periode_sur_les_deux_ecrans(): void
    {
        $parent = ParentEleve::factory()->create(['user_id' => $this->connecter('parent')->id]);
        $enfants = Eleve::factory()->count(3)->sequence(
            ['prenoms' => 'Anne-Christine Marie-Thérèse'],
            ['prenoms' => 'Joséphine-Clémence Geneviève'],
            ['prenoms' => 'Jean-Baptiste Emmanuel'],
        )->create();
        foreach ($enfants as $enfant) {
            AssociationParentale::factory()->create(['parent_id' => $parent->id, 'eleve_id' => $enfant->id]);
        }
        $eleve = $enfants[1];
        $autre = $this->publier($enfants[0], '2026-2027');
        $choisi = $this->publier($eleve, '2025-2026');
        $recent = $this->publier($eleve, '2026-2027');

        $this->get(route('parent.resultats', ['enfant' => $eleve->id, 'resultat' => $choisi->id]))
            ->assertOk()
            ->assertSee('Résultats de '.$eleve->nomComplet())
            ->assertSee($enfants[0]->prenoms)
            ->assertSee($enfants[2]->prenoms)
            ->assertSee(route('parent.resultats', ['enfant' => $eleve->id, 'resultat' => $recent->id]))
            ->assertSee(route('parent.documents.telecharger', ['releve', $choisi->id]))
            ->assertDontSee(route('parent.documents.telecharger', ['releve', $recent->id]));

        $this->get(route('parent.documents', $eleve->id))
            ->assertOk()
            ->assertSee('Documents de '.$eleve->nomComplet())
            ->assertSee('Trimestre 1 · 2025-2026')
            ->assertSee('Trimestre 1 · 2026-2027')
            ->assertSee('aria-describedby="publication-'.$choisi->id.'"', false)
            ->assertSee('id="publication-'.$choisi->id.'"', false)
            ->assertSee(route('parent.documents.telecharger', ['releve', $choisi->id]))
            ->assertDontSee(route('parent.documents.telecharger', ['releve', $autre->id]));
    }

    private function publier(Eleve $eleve, string $annee): ResultatPublie
    {
        $resultat = Resultat::factory()->create(['inscription_id' => Inscription::factory()->validee()->for($eleve)]);

        return ResultatPublie::factory()->create([
            'resultat_id' => $resultat->id,
            'document_id' => Document::factory()->for($resultat),
            'contenu' => [
                'annee' => $annee, 'classe' => '6e A', 'source' => 'Trimestre 1',
                'moyenne' => '14.50', 'base' => '20', 'rang' => null, 'appreciation' => null, 'decision' => null,
                'matieres' => array_fill(0, 15, ['libelle' => 'Mathématiques', 'coefficient' => '4', 'moyenne' => '16']),
            ],
        ]);
    }
}
