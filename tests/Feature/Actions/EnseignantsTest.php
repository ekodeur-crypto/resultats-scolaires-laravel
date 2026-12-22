<?php

namespace Tests\Feature\Actions;

use App\Actions\Enseignants\AffecterEnseignant;
use App\Actions\Enseignants\EnregistrerEnseignant;
use App\Actions\Enseignants\RattacherCompte;
use App\Actions\Enseignants\RemplacerEnseignant;
use App\Actions\Enseignants\TerminerAffectation;
use App\Enums\StatutAffectation;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Enseignant;
use App\Models\MatiereEnseignee;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\Cible;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ExecuteActions;
use Tests\TestCase;

/** Dossiers, affectations et remplacements des enseignants (F-ENS-001 à 005, RB-ENS-001 à 006). */
class EnseignantsTest extends TestCase
{
    use ExecuteActions, RefreshDatabase;

    private ClasseAnnuelle $classe;

    private MatiereEnseignee $maths;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-22 10:00:00');
        $this->proviseur = $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->courante()->create(['intitule' => '2026-2027']);
        $this->classe = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $annee->id]);
        $this->maths = MatiereEnseignee::factory()->create(['annee_scolaire_id' => $annee->id, 'niveau_id' => $this->classe->niveau_id]);
    }

    private function affecter(Enseignant $enseignant, array $dates = []): Affectation
    {
        return $this->fait(AffecterEnseignant::class, $enseignant, $this->classe, $this->maths->matiere, $dates);
    }

    public function test_une_affectation_demande_une_matiere_de_la_classe_et_des_dates_de_l_annee(): void
    {
        [$enseignant, $inactif] = [Enseignant::factory()->create(), Enseignant::factory()->create(['statut' => 'inactif'])];
        $ailleurs = MatiereEnseignee::factory()->create(['annee_scolaire_id' => $this->classe->annee_scolaire_id])->matiere;

        $this->erreurSur('matiere', fn () => $this->fait(AffecterEnseignant::class, $enseignant, $this->classe, $ailleurs));
        $this->erreurSur('enseignant', fn () => $this->affecter($inactif));
        $this->erreurSur('debut', fn () => $this->affecter($enseignant, ['debut' => '2026-08-31']));
        $this->erreurSur('fin', fn () => $this->affecter($enseignant, ['debut' => '2026-10-02', 'fin' => '2026-10-01']));

        $this->assertSame('2026-09-01', $this->affecter($enseignant, ['fin' => '2026-10-31'])->debut->toDateString());
        $this->erreurSur('enseignant', fn () => $this->affecter($enseignant, ['debut' => '2026-10-31']));
        $this->affecter($enseignant, ['debut' => '2026-11-01']);
        $this->assertSame(2, $enseignant->affectations()->count());
    }

    /** RB-ENS-006 : le dernier jour est inclus, puis l'accès s'arrête seul. */
    public function test_l_acces_s_arrete_apres_le_dernier_jour(): void
    {
        $compte = User::factory()->create()->assignRole('enseignant');
        $enseignant = Enseignant::factory()->create();
        $this->fait(RattacherCompte::class, $enseignant, $compte);
        $affectation = $this->affecter($enseignant);
        $ouverte = fn (): bool => Autorisation::peut($compte->fresh(), 'eleves.consulter', $this->classe);

        $this->fait(TerminerAffectation::class, $affectation, '2026-12-22');
        $this->assertTrue($ouverte());
        $this->travelTo('2026-12-23 00:00:01');
        $this->assertFalse($ouverte());

        $terminee = $this->affecter(Enseignant::factory()->create());
        $this->fait(TerminerAffectation::class, $terminee, '2026-12-20');
        $this->assertSame(StatutAffectation::Terminee, $terminee->fresh()->statut);
        $this->erreurSur('affectation', fn () => $this->fait(TerminerAffectation::class, $terminee, '2026-12-21'));
        $this->erreurSur('fin', fn () => $this->fait(TerminerAffectation::class, $affectation, '2026-08-01'));
    }

    public function test_un_remplacement_temporaire_garde_le_titulaire_et_finit_seul(): void
    {
        [$titulaire, $remplacant, $autre] = Enseignant::factory(3)->create();
        $affectation = $this->affecter($titulaire);
        $remplacer = fn (Enseignant $e, array $d = []) => fn () => $this->fait(RemplacerEnseignant::class, $affectation, $e, ['nature' => 'temporaire', 'debut' => '2027-01-04', 'fin' => '2027-02-01', ...$d]);

        $this->erreurSur('fin', $remplacer($remplacant, ['fin' => null]));
        $this->erreurSur('enseignant', $remplacer($titulaire));
        $remplacement = $remplacer($remplacant)();

        $this->assertNull($affectation->fresh()->fin);
        $this->assertSame(['2027-01-04', '2027-02-01'], [$remplacement->remplacante->debut->toDateString(), $remplacement->remplacante->fin->toDateString()]);
        $this->erreurSur('debut', $remplacer($autre, ['debut' => '2027-02-01', 'fin' => '2027-03-01']));
        $remplacer($autre, ['debut' => '2027-02-02', 'fin' => '2027-03-01'])();
    }

    public function test_un_enseignant_affecte_ne_se_desactive_pas(): void
    {
        $enseignant = $this->fait(EnregistrerEnseignant::class, ['nom' => 'Mensah', 'prenoms' => 'Kofi', 'matricule' => 'ENS-1']);
        $inactif = ['nom' => 'Mensah', 'prenoms' => 'Kofi', 'statut' => 'inactif'];
        $affectation = $this->affecter($enseignant);

        $this->erreurSur('matricule', fn () => $this->fait(EnregistrerEnseignant::class, ['nom' => 'A', 'prenoms' => 'B', 'matricule' => 'ens-1']));
        $this->erreurSur('statut', fn () => $this->fait(EnregistrerEnseignant::class, $inactif, $enseignant));
        $this->fait(TerminerAffectation::class, $affectation, '2026-12-21');
        $this->fait(EnregistrerEnseignant::class, $inactif, $enseignant);
        $this->assertSame('inactif', $enseignant->fresh()->statut->value);
    }

    public function test_un_delegue_n_affecte_que_dans_son_perimetre(): void
    {
        $autre = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $this->classe->annee_scolaire_id, 'niveau_id' => $this->classe->niveau_id]);
        $delegue = $this->delegue(Cible::sur($this->classe), 'affectations.creer');
        $enseignant = Enseignant::factory()->create();
        $affectation = app(AffecterEnseignant::class)->executer($delegue, $enseignant, $this->classe, $this->maths->matiere);

        $this->interdit($delegue, AffecterEnseignant::class, $enseignant, $autre, $this->maths->matiere);
        $this->interdit($delegue, TerminerAffectation::class, $affectation, '2026-12-22');
        $this->interdit($delegue, RemplacerEnseignant::class, $affectation, $enseignant, []);
        $this->interdit($delegue, EnregistrerEnseignant::class, []);
        $this->interdit($delegue, RattacherCompte::class, $enseignant, $delegue);
    }
}
