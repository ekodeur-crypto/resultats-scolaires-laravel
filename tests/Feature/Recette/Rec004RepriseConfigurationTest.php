<?php

namespace Tests\Feature\Recette;

use App\Actions\AnneesScolaires\PreparerReprise;
use App\Actions\AnneesScolaires\ValiderReprise;
use App\Actions\Pedagogie\DefinirCoefficient;
use App\Actions\Pedagogie\ModifierClasseAnnuelle;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Coefficient;
use App\Models\Enseignant;
use App\Models\Inscription;
use App\Models\MatiereEnseignee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** REC-004 : reprise sélective, dont le résultat est indépendant de l'année d'origine (F-ANN-002, RB-ANN-002 à 004). */
class Rec004RepriseConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seuls_les_elements_choisis_sont_copies_et_deviennent_independants(): void
    {
        $proviseur = $this->connecter('proviseur');
        $source = AnneeScolaire::factory()->create(['intitule' => '2025-2026']);
        $cible = AnneeScolaire::factory()->create(['intitule' => '2026-2027']);
        [$reprise, $laissee] = ClasseAnnuelle::factory(2)->create(['annee_scolaire_id' => $source->id, 'effectif_maximum' => 40, 'titulaire_id' => Enseignant::factory()]);
        Inscription::factory()->create(['classe_annuelle_id' => $reprise->id, 'annee_scolaire_id' => $source->id]);
        $matiere = MatiereEnseignee::factory()->create(['annee_scolaire_id' => $source->id, 'niveau_id' => null, 'classe_annuelle_id' => $reprise->id, 'ordre_affichage' => 3]);
        Coefficient::factory()->create(['matiere_enseignee_id' => $matiere->id, 'valeur' => '2', 'applicable_du' => '2025-09-01', 'applicable_au' => '2025-12-31']);
        Coefficient::factory()->create(['matiere_enseignee_id' => $matiere->id, 'valeur' => '4.5', 'applicable_du' => '2026-01-01']);

        $preparee = app(PreparerReprise::class)->executer($proviseur, $source, $cible, ['classes' => [$reprise->id], 'matieres' => [$matiere->id], 'coefficients' => true]);
        $this->assertSame(0, $cible->classesAnnuelles()->count());
        app(ValiderReprise::class)->executer($proviseur, $preparee);

        $copie = $cible->classesAnnuelles()->sole();
        $this->assertSame([$reprise->classe_id, 40, null], [$copie->classe_id, $copie->effectif_maximum, $copie->titulaire_id]);
        $matiereCopiee = $cible->matieresEnseignees()->sole();
        $this->assertSame([$copie->id, 3], [$matiereCopiee->classe_annuelle_id, $matiereCopiee->ordre_affichage]);
        $coefficient = $matiereCopiee->coefficients()->sole();
        $this->assertSame(['4.50', '2026-09-01'], [$coefficient->valeur, $coefficient->applicable_du->toDateString()]);
        $this->assertSame(0, $cible->inscriptions()->count());

        app(DefinirCoefficient::class)->executer($proviseur, $matiereCopiee, ['valeur' => '7']);
        app(ModifierClasseAnnuelle::class)->executer($proviseur, $copie, ['libelle' => 'Renommée']);

        $this->assertSame(['2.00', '4.50'], $matiere->coefficients()->orderBy('applicable_du')->pluck('valeur')->all());
        $this->assertSame($reprise->libelle, $reprise->fresh()->libelle);
    }
}
