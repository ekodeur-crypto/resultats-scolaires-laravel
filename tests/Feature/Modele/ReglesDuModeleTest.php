<?php

namespace Tests\Feature\Modele;

use App\Enums\EtatDelegation;
use App\Enums\StatutCompte;
use App\Enums\TypeOperationAnnee;
use App\Enums\TypePerimetre;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\AssociationParentale;
use App\Models\ClasseAnnuelle;
use App\Models\Coefficient;
use App\Models\CritereDepartage;
use App\Models\Delegation;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\JournalAudit;
use App\Models\MatiereEnseignee;
use App\Models\Niveau;
use App\Models\OperationAnnee;
use App\Models\ParametresCalcul;
use App\Models\ParametresNotation;
use App\Models\Perimetre;
use App\Models\ProfilAdministratif;
use App\Models\User;
use App\Models\VersionProfil;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use LogicException;
use Tests\TestCase;

/** Règles garanties par la base ou par les modèles, d'après le MCD (document 09). */
class ReglesDuModeleTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_compte_existe_sans_courriel_mais_pas_deux_fois_le_meme_identifiant(): void
    {
        User::factory()->count(2)->create(['email' => null]);
        User::factory()->create(['identifiant' => '2026-00042']);

        $this->assertThrows(fn () => User::factory()->create(['identifiant' => '2026-00042']), QueryException::class);
    }

    public function test_le_statut_d_un_compte_ne_s_assigne_pas_en_masse(): void
    {
        $compte = User::factory()->create();
        $compte->fill(['statut' => StatutCompte::Desactive]);

        $this->assertTrue($compte->estActif());
        $this->assertFalse(User::factory()->create(['statut' => StatutCompte::Suspendu])->estActif());
    }

    /** RB-ELE-006, RB-ELE-010 : un dossier, plusieurs inscriptions. */
    public function test_un_redoublement_garde_le_dossier_et_l_ancienne_inscription(): void
    {
        $eleve = Eleve::factory()->create();
        Inscription::factory()->for($eleve)->count(2)->create();

        $this->assertCount(2, $eleve->inscriptions);
    }

    public function test_un_eleve_n_a_qu_une_inscription_par_annee(): void
    {
        $eleve = Eleve::factory()->create();
        $classe = ClasseAnnuelle::factory()->create();
        Inscription::factory()->for($eleve)->for($classe)->create();

        $this->assertThrows(fn () => Inscription::factory()->for($eleve)->for($classe)->create(), QueryException::class);
    }

    public function test_une_inscription_annulee_n_empeche_pas_d_inscrire_l_eleve_la_meme_annee(): void
    {
        $eleve = Eleve::factory()->create();
        $classe = ClasseAnnuelle::factory()->create();
        Inscription::factory()->for($eleve)->for($classe)->annulee()->create();
        Inscription::factory()->for($eleve)->for($classe)->validee()->create();

        $this->assertCount(2, $eleve->inscriptions);
        $this->assertSame(1, $classe->effectif());
    }

    /** RB-ANN-001 : la classe et l'année doivent concorder. */
    public function test_la_base_refuse_une_classe_d_une_autre_annee(): void
    {
        $classe = ClasseAnnuelle::factory()->create();
        $autre = ['classe_annuelle_id' => $classe, 'annee_scolaire_id' => AnneeScolaire::factory()];

        $this->assertThrows(fn () => Inscription::factory()->create($autre), QueryException::class);
        $this->assertThrows(fn () => Affectation::factory()->create($autre), QueryException::class);
        $this->assertThrows(fn () => MatiereEnseignee::factory()->create($autre), QueryException::class);
    }

    public function test_une_seule_annee_est_courante(): void
    {
        AnneeScolaire::factory()->count(2)->create();
        $courante = AnneeScolaire::factory()->courante()->create();

        $this->assertTrue(AnneeScolaire::courante()->is($courante));
        $this->assertThrows(fn () => AnneeScolaire::factory()->courante()->create(), QueryException::class);
    }

    public function test_une_seule_version_de_parametres_est_courante(): void
    {
        foreach ([ParametresNotation::class, ParametresCalcul::class] as $classe) {
            $classe::factory()->create(['est_courante' => true]);
            $this->assertThrows(fn () => $classe::factory()->create(['est_courante' => true]), QueryException::class);
        }
    }

    public function test_il_n_y_a_qu_un_etablissement(): void
    {
        Etablissement::factory()->create();

        $this->assertThrows(fn () => Etablissement::factory()->create(), QueryException::class);
    }

    /** RB-CFG-002, RB-CFG-003. */
    public function test_des_parametres_valides_ne_changent_plus(): void
    {
        $parametres = ParametresCalcul::factory()->validee()->create();

        $this->assertThrows(fn () => $parametres->update(['nombre_decimales' => 3]), LogicException::class);
        $this->assertThrows(fn () => CritereDepartage::factory()->create(['parametres_calcul_id' => $parametres]), LogicException::class);
        $this->assertSame(2, $parametres->fresh()->nombre_decimales);
        $this->assertTrue($parametres->fresh()->update(['est_courante' => true]));
    }

    /** RB-ADM-005. */
    public function test_un_profil_n_a_qu_une_version_appliquee(): void
    {
        $profil = ProfilAdministratif::factory()->create();
        VersionProfil::factory()->for($profil, 'profil')->create(['numero' => 1]);
        $appliquee = VersionProfil::factory()->for($profil, 'profil')->appliquee()->create(['numero' => 2]);

        $this->assertTrue($profil->versionAppliquee->is($appliquee));
        $this->assertThrows(
            fn () => VersionProfil::factory()->for($profil, 'profil')->appliquee()->create(['numero' => 3]),
            QueryException::class,
        );
    }

    /** RB-PAR-001, RB-PAR-005. */
    public function test_un_parent_dissocie_ne_voit_plus_l_eleve_mais_le_lien_reste(): void
    {
        $lien = AssociationParentale::factory()->create();
        $parent = $lien->parent;
        $this->assertCount(1, $parent->enfants()->get());
        $this->assertThrows(
            fn () => AssociationParentale::factory()->create($lien->only('parent_id', 'eleve_id')),
            QueryException::class,
        );

        $lien->update(['statut' => 'retiree', 'fin' => today(), 'motif_fin' => 'Erreur']);

        $this->assertCount(0, $parent->enfants()->get());
        AssociationParentale::factory()->create($lien->only('parent_id', 'eleve_id'));
        $this->assertCount(2, $parent->associations()->get());
        $this->assertCount(1, $parent->enfants()->get());
    }

    /** SEC-008. */
    public function test_une_delegation_suit_ses_dates_et_sa_revocation(): void
    {
        $debut = Carbon::parse('2026-10-01 08:00');
        $delegation = Delegation::factory()->create(['debut' => $debut, 'fin' => $debut->copy()->addDays(2)]);

        foreach ([[-1, EtatDelegation::AVenir], [0, EtatDelegation::Active], [47, EtatDelegation::Active], [48, EtatDelegation::Expiree]] as [$heures, $etat]) {
            $date = $debut->copy()->addHours($heures);
            $this->assertSame($etat, $delegation->etat($date));
            $this->assertSame($etat === EtatDelegation::Active, Delegation::actives($date)->exists());
        }

        $delegation->update(['revoquee_le' => $debut->copy()->addDay(), 'motif_revocation' => 'Retour']);
        $this->assertSame(EtatDelegation::Revoquee, $delegation->etat($debut->copy()->addHours(30)));
        $this->assertFalse(Delegation::actives($debut->copy()->addHours(30))->exists());
    }

    public function test_un_perimetre_a_un_porteur_et_la_cible_de_son_type(): void
    {
        $niveau = Niveau::factory()->create();
        $valide = Perimetre::factory()->create(['type' => TypePerimetre::Niveau, 'niveau_id' => $niveau]);
        $this->assertTrue($valide->niveau->is($niveau));

        foreach ([
            ['delegation_id' => null],
            ['type' => TypePerimetre::Classe],
            ['type' => TypePerimetre::Classe, 'niveau_id' => $niveau],
            ['type' => TypePerimetre::Etablissement, 'niveau_id' => $niveau],
            ['type' => TypePerimetre::Examen],
        ] as $invalide) {
            $this->assertThrows(fn () => Perimetre::factory()->create($invalide), LogicException::class);
        }
    }

    public function test_un_perimetre_est_actif_jusqu_a_sa_date_de_fin_incluse(): void
    {
        $perimetre = Perimetre::factory()->create(['debut' => '2026-10-01', 'fin' => '2026-10-31']);

        $this->assertFalse($perimetre->estActif(Carbon::parse('2026-09-30 23:00')));
        $this->assertTrue($perimetre->estActif(Carbon::parse('2026-10-31 18:00')));
        $this->assertFalse($perimetre->estActif(Carbon::parse('2026-11-01')));
    }

    /** RB-PED-003, RB-PED-004. */
    public function test_le_coefficient_est_positif_et_se_lit_a_une_date(): void
    {
        $matiere = MatiereEnseignee::factory()->create();
        Coefficient::factory()->for($matiere)->create(['valeur' => '2', 'applicable_du' => '2026-09-01', 'applicable_au' => '2026-12-31']);
        Coefficient::factory()->for($matiere)->create(['valeur' => '3.50', 'applicable_du' => '2027-01-01']);

        $this->assertNull($matiere->coefficientAu(Carbon::parse('2026-08-31')));
        $this->assertSame('2.00', $matiere->coefficientAu(Carbon::parse('2026-12-31')));
        $this->assertSame('3.50', $matiere->coefficientAu(Carbon::parse('2027-01-01')));

        foreach (['0', '-1', '0.001'] as $valeur) {
            $this->assertThrows(fn () => Coefficient::factory()->create(['valeur' => $valeur]), LogicException::class);
        }
    }

    /** RB-PED-001. */
    public function test_une_matiere_enseignee_a_un_contexte_unique(): void
    {
        $this->assertThrows(fn () => MatiereEnseignee::factory()->create(['niveau_id' => null]), LogicException::class);

        $matiere = MatiereEnseignee::factory()->create();
        $this->assertThrows(
            fn () => MatiereEnseignee::factory()->create($matiere->only('annee_scolaire_id', 'matiere_id', 'niveau_id')),
            QueryException::class,
        );
    }

    /** RB-ENS-006. */
    public function test_une_affectation_terminee_n_est_plus_active(): void
    {
        Affectation::factory()->create(['debut' => '2026-09-01', 'fin' => '2026-12-18']);

        $this->assertTrue(Affectation::actives(Carbon::parse('2026-12-18 17:00'))->exists());
        $this->assertFalse(Affectation::actives(Carbon::parse('2026-12-19'))->exists());
        Affectation::query()->update(['statut' => 'terminee']);
        $this->assertFalse(Affectation::actives(Carbon::parse('2026-10-01'))->exists());
    }

    /** RB-ANN-006. */
    public function test_cloturer_ou_rouvrir_une_annee_demande_un_motif(): void
    {
        OperationAnnee::factory()->create();

        $this->assertThrows(
            fn () => OperationAnnee::factory()->create(['operation' => TypeOperationAnnee::Reouverture]),
            LogicException::class,
        );
    }

    /** RB-AUD-003. */
    public function test_le_journal_d_audit_est_en_lecture_seule(): void
    {
        $trace = JournalAudit::factory()->create(['ancienne_valeur' => ['nom' => 'Afi']]);

        $this->assertSame(['nom' => 'Afi'], $trace->fresh()->ancienne_valeur);
        $this->assertThrows(fn () => $trace->update(['motif' => 'autre']), LogicException::class);
    }

    public function test_le_niveau_suivant_suit_l_ordre_et_ignore_les_niveaux_inactifs(): void
    {
        $sixieme = Niveau::factory()->create(['ordre' => 1]);
        Niveau::factory()->create(['ordre' => 2, 'actif' => false]);
        $quatrieme = Niveau::factory()->create(['ordre' => 3]);

        $this->assertTrue($sixieme->niveauSuivant()->is($quatrieme));
        $this->assertNull($quatrieme->niveauSuivant());
    }
}
