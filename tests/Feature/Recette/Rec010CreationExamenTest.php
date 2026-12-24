<?php

namespace Tests\Feature\Recette;

use App\Actions\Configuration\EnregistrerBareme;
use App\Actions\Examens\ValiderConfiguration;
use App\Actions\Pedagogie\DefinirCoefficient;
use App\Enums\RegleStatut;
use App\Enums\StatutExamen;
use App\Models\MatiereEnseignee;
use App\Models\ParametresNotation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PrepareUnExamen;
use Tests\TestCase;

/** REC-010 : création d'un examen correctement configuré, que la configuration générale ne change plus (F-EXA-002, F-EXA-006). */
class Rec010CreationExamenTest extends TestCase
{
    use PrepareUnExamen, RefreshDatabase;

    public function test_un_examen_complet_se_valide_et_garde_sa_configuration(): void
    {
        $this->preparerEcole();
        $examen = $this->creer();
        $this->assertSame(['COMPO-T1-01', StatutExamen::Brouillon, '1.00'], [$examen->code, $examen->statut, $examen->fresh()->coefficient]);

        $maths = $this->epreuve($examen, $this->maths);
        $this->epreuve($examen, $this->francais);
        $this->assertSame(StatutExamen::Valide, $this->fait(ValiderConfiguration::class, $examen)->statut);
        $this->assertSame(2, $examen->participations()->count());

        // Tout change dans la configuration générale (RB-PED-005, RB-CFG-002).
        $this->travelTo('2027-01-11');
        $enseignee = MatiereEnseignee::query()->where('matiere_id', $this->maths->id)->sole();
        $this->fait(DefinirCoefficient::class, $enseignee, ['valeur' => '5', 'motif' => 'Réforme']);
        MatiereEnseignee::query()->get()->each->update(['bareme_id' => null]);
        $this->erreurSur('note_maximale', fn () => $this->fait(EnregistrerBareme::class, ['libelle' => 'Sur 40', 'note_minimale' => '0', 'note_maximale' => '40'], $this->sur20));
        ParametresNotation::query()->where('est_courante', true)->sole()->update(['est_courante' => false]);
        ParametresNotation::factory()->validee()->create(['est_courante' => true, 'regle_absence_justifiee' => RegleStatut::CompterZero]);

        $this->assertSame(['4.00', '4.00'], $examen->matieres()->where('matiere_id', $this->maths->id)->get()->pluck('coefficient')->all());
        $this->assertSame('20.00', $maths->fresh()->note_maximale);
        $this->assertSame(RegleStatut::ExclureDuCalcul, $examen->fresh()->regle_absence_justifiee);
        $this->assertSame(StatutExamen::Valide, $examen->fresh()->statut);
    }
}
