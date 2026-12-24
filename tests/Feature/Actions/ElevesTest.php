<?php

namespace Tests\Feature\Actions;

use App\Actions\Eleves\AjouterResultatAnterieur;
use App\Actions\Eleves\ChangerClasse;
use App\Actions\Eleves\ChangerStatutInscription;
use App\Actions\Eleves\DemanderChangement;
use App\Actions\Eleves\EnregistrerDepart;
use App\Actions\Eleves\EnregistrerEleve;
use App\Actions\Eleves\ModifierInscription;
use App\Actions\Eleves\PreparerInscription;
use App\Actions\Eleves\TraiterDemande;
use App\Enums\StatutAnnee;
use App\Enums\StatutChangement;
use App\Enums\StatutInscription as Statut;
use App\Models\AnneeScolaire;
use App\Models\ChangementClasse;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\JournalAudit;
use App\Models\User;
use App\Support\Autorisation\Cible;
use App\Support\Eleves\ParcoursEleve;
use App\Support\Eleves\RechercheDoublons;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ExecuteActions;
use Tests\TestCase;

/** Dossiers, inscriptions, changements de classe et départs (F-ELE-001 à 010, RB-ELE-001 à 009). */
class ElevesTest extends TestCase
{
    use ExecuteActions, RefreshDatabase;

    private const AMA = ['nom' => 'Mensah', 'prenoms' => 'Ama Élise', 'date_naissance' => '2012-03-04', 'sexe' => 'F'];

    private AnneeScolaire $annee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-22 10:00:00');
        $this->proviseur = $this->connecter('proviseur');
        $this->annee = AnneeScolaire::factory()->courante()->create(['intitule' => '2026-2027']);
    }

    private function classe(array $donnees = []): ClasseAnnuelle
    {
        return ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $this->annee->id, ...$donnees]);
    }

    private function inscrit(ClasseAnnuelle $classe, array $donnees = []): Inscription
    {
        return Inscription::factory()->validee()->create(['classe_annuelle_id' => $classe->id, 'annee_scolaire_id' => $this->annee->id, 'date_effet' => '2026-09-01', ...$donnees]);
    }

    #[DataProvider('ressemblances')]
    public function test_un_dossier_ressemblant_est_signale(array $existant, bool $signale): void
    {
        Eleve::factory()->create([...self::AMA, ...$existant]);

        $this->assertCount($signale ? 1 : 0, RechercheDoublons::pour(self::AMA + ['identifiant_administratif' => 'TG-1']));
    }

    /** @return iterable<string, array{array<string, string>, bool}> */
    public static function ressemblances(): iterable
    {
        yield 'accents, majuscules et ordre' => [['nom' => 'AMA ELISE', 'prenoms' => 'MENSAH'], true];
        yield 'faute de frappe, même date' => [['nom' => 'Mensa'], true];
        yield 'même nom, autre date' => [['date_naissance' => '2011-03-04'], true];
        yield 'même identifiant administratif' => [['nom' => 'Kossi', 'prenoms' => 'Yao', 'date_naissance' => '2010-01-01', 'identifiant_administratif' => 'tg 1'], true];
        yield 'autre élève né le même jour' => [['nom' => 'Kossi', 'prenoms' => 'Yao'], false];
        yield 'autre prénom, autre date' => [['prenoms' => 'Yao', 'date_naissance' => '2011-03-04'], false];
    }

    public function test_creer_malgre_un_doublon_demande_de_l_avoir_verifie(): void
    {
        $jumelle = Eleve::factory()->create([...self::AMA, 'prenoms' => 'Afi']);
        $this->erreurSur('doublons', fn () => $this->fait(EnregistrerEleve::class, self::AMA));
        $this->erreurSur('doublons', fn () => $this->fait(EnregistrerEleve::class, self::AMA, null, [$jumelle->id + 1]));

        $eleve = $this->fait(EnregistrerEleve::class, self::AMA, null, [$jumelle->id]);
        $this->fait(EnregistrerEleve::class, [...self::AMA, 'telephone' => '+228 90 00 00 00'], $eleve, [$jumelle->id]);
        $this->assertSame('+228 90 00 00 00', $eleve->fresh()->telephone);
    }

    public function test_le_matricule_suit_le_dernier_de_l_annee_et_ne_change_pas(): void
    {
        Eleve::factory()->create(['matricule' => '2025-00090']);
        Eleve::factory()->create(['matricule' => '2026-00041']);
        $eleve = $this->fait(EnregistrerEleve::class, self::AMA);
        $this->assertSame('2026-00042', $eleve->matricule);

        $this->fait(EnregistrerEleve::class, [...self::AMA, 'matricule' => 'X'], $eleve);
        $this->assertSame('2026-00042', $eleve->fresh()->matricule);

        $this->travelTo('2027-01-05');
        $this->assertSame('2027-00001', $this->fait(EnregistrerEleve::class, [...self::AMA, 'nom' => 'Kossi', 'prenoms' => 'Yao', 'date_naissance' => '2011-01-01'])->matricule);
    }

    public function test_une_inscription_incorrecte_est_refusee(): void
    {
        [$eleve, $classe] = [Eleve::factory()->create(), $this->classe()];
        $preparer = fn (Eleve $e, ClasseAnnuelle $c, array $d = []) => fn () => $this->fait(PreparerInscription::class, $e, $c, $d);

        $this->erreurSur('classe', $preparer($eleve, $this->classe(['statut' => 'fermee'])));
        $this->erreurSur('date_effet', $preparer($eleve, $classe, ['type' => 'admission_en_cours']));
        $this->erreurSur('date_effet', $preparer($eleve, $classe, ['date_effet' => '2026-08-31']));
        $this->erreurSur('type', $preparer($eleve, $classe, ['type' => 'passage']));
        $this->erreurSur('eleve', $preparer(Eleve::factory()->create(['fusionne_dans_id' => $eleve->id]), $classe));
        $cloturee = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => AnneeScolaire::factory()->create(['statut' => StatutAnnee::Cloturee])->id]);
        $this->erreurSur('annee', $preparer($eleve, $cloturee));

        $preparer($eleve, $classe)();
        $this->erreurSur('eleve', $preparer($eleve, $classe));

        // RB-ELE-005 : l'année suivante passe par une décision, jamais par une nouvelle « première inscription ».
        $ancien = Inscription::factory()->validee()->create()->eleve;
        $this->erreurSur('eleve', $preparer($ancien, $classe));
    }

    /** Passages de statut de la page 8 du MCD. */
    public function test_seuls_les_passages_prevus_sont_possibles(): void
    {
        $permis = [
            'en_preparation' => ['en_attente_validation', 'annulee'],
            'en_attente_validation' => ['validee', 'annulee'],
            'validee' => ['suspendue'],
            'suspendue' => ['validee'],
            'annulee' => [],
            'terminee' => [],
        ];
        $classe = $this->classe();

        foreach ($permis as $depart => $arrivees) {
            foreach (Statut::cases() as $arrivee) {
                $changer = fn () => $this->fait(ChangerStatutInscription::class, $this->inscrit($classe, ['statut' => $depart]), $arrivee, 'Motif');
                in_array($arrivee->value, $arrivees, true)
                    ? $this->assertSame($arrivee, $changer()->statut)
                    : $this->erreurSur('statut', $changer);
            }
        }

        $this->erreurSur('motif', fn () => $this->fait(ChangerStatutInscription::class, $this->inscrit($classe), Statut::Suspendue, ' '));
    }

    public function test_une_classe_complete_refuse_une_validation_et_un_changement(): void
    {
        [$pleine, $autre] = [$this->classe(['effectif_maximum' => 1]), $this->classe()];
        $this->inscrit($pleine, ['statut' => Statut::Suspendue]);

        $this->erreurSur('classe', fn () => $this->fait(ChangerStatutInscription::class, $this->inscrit($pleine, ['statut' => Statut::EnAttenteValidation]), Statut::Validee));
        $this->erreurSur('classe', fn () => $this->fait(ChangerClasse::class, $this->inscrit($autre), $pleine, ['date_effet' => '2026-12-01', 'motif' => 'Niveau']));
    }

    public function test_une_inscription_validee_ne_se_corrige_plus(): void
    {
        [$classe, $autre] = [$this->classe(), $this->classe()];
        $enPreparation = $this->inscrit($classe, ['statut' => Statut::EnPreparation]);

        $this->fait(ModifierInscription::class, $enPreparation, $autre, ['date_effet' => '2026-10-01']);
        $this->assertSame($autre->id, $enPreparation->fresh()->classe_annuelle_id);
        $this->erreurSur('inscription', fn () => $this->fait(ModifierInscription::class, $this->inscrit($classe), $autre, ['date_effet' => '2026-10-01']));
    }

    public function test_un_changement_impossible_est_refuse(): void
    {
        [$classe, $autre] = [$this->classe(), $this->classe()];
        $inscription = $this->inscrit($classe, ['date_effet' => '2026-10-01']);
        $changer = fn (ClasseAnnuelle $c, array $d = []) => fn () => $this->fait(ChangerClasse::class, $inscription, $c, ['date_effet' => '2026-11-02', 'motif' => 'Option', ...$d]);

        $this->erreurSur('motif', $changer($autre, ['motif' => '']));
        $this->erreurSur('date_effet', $changer($autre, ['date_effet' => '2026-12-23']));
        $this->erreurSur('date_effet', $changer($autre, ['date_effet' => '2026-09-30']));
        $this->erreurSur('classe', $changer($classe));
        $this->erreurSur('classe', $changer(ClasseAnnuelle::factory()->create()));

        $changer($autre)();
        $this->erreurSur('date_effet', $changer($classe, ['date_effet' => '2026-11-01']));
    }

    public function test_une_demande_ne_bouge_rien_avant_sa_validation(): void
    {
        [$classe, $autre] = [$this->classe(), $this->classe()];
        $inscription = $this->inscrit($classe);
        $demander = fn (string $date) => fn () => $this->fait(DemanderChangement::class, $inscription, $autre, ['date_effet' => $date, 'motif' => 'Option']);

        $demande = $demander('2027-01-04')();
        $this->assertSame($classe->id, $inscription->fresh()->classe_annuelle_id);
        $this->erreurSur('inscription', $demander('2026-12-01'));
        $this->erreurSur('inscription', fn () => $this->fait(ChangerClasse::class, $inscription, $autre, ['date_effet' => '2026-12-01', 'motif' => 'Option']));
        $this->erreurSur('date_effet', fn () => $this->fait(TraiterDemande::class, $demande, StatutChangement::Validee));
        $this->erreurSur('motif', fn () => $this->fait(TraiterDemande::class, $demande, StatutChangement::Refusee));

        $this->fait(TraiterDemande::class, $demande, StatutChangement::Refusee, 'Classe trop chargée');
        $this->assertSame($classe->id, $inscription->fresh()->classe_annuelle_id);
        $this->erreurSur('demande', fn () => $this->fait(TraiterDemande::class, $demande, StatutChangement::Validee));

        $this->fait(TraiterDemande::class, $demander('2026-12-22')(), StatutChangement::Validee);
        $this->assertSame($autre->id, $inscription->fresh()->classe_annuelle_id);
    }

    /** RB-ELE-009. */
    public function test_un_depart_termine_l_inscription_et_garde_le_dossier(): void
    {
        $classe = $this->classe();
        $inscription = $this->inscrit($classe);
        $demande = $this->fait(DemanderChangement::class, $inscription, $this->classe(), ['date_effet' => '2027-01-04', 'motif' => 'Option']);
        $partir = fn (array $d = []) => fn () => $this->fait(EnregistrerDepart::class, $inscription, ['date' => '2026-12-18', 'motif' => 'Déménagement', ...$d]);

        $this->erreurSur('motif', $partir(['motif' => '']));
        $this->erreurSur('date', $partir(['date' => '2026-12-23']));
        $partir()();

        $this->assertSame(Statut::Terminee, $inscription->fresh()->statut);
        $this->assertSame(StatutChangement::Annulee, $demande->fresh()->statut);
        $this->assertSame(0, $classe->effectif());
        $this->assertSame('Déménagement', ParcoursEleve::pour($this->proviseur, $inscription->eleve)->sole()->depart->motif);
        $this->erreurSur('inscription', $partir());
    }

    /** RB-ELE-008, RB-NOT-004 : provenance gardée, valeur absente jamais transformée en zéro. */
    public function test_un_resultat_anterieur_garde_sa_provenance_et_son_bareme(): void
    {
        $admis = $this->inscrit($this->classe(), ['type' => 'admission_en_cours']);
        $saisie = ['etablissement_origine' => 'Lycée de Kara', 'periode_origine' => 'Trimestre 1', 'matiere_origine' => 'Maths', 'nature' => 'note', 'valeur' => '35,5', 'note_maximale' => '40'];

        $resultat = $this->fait(AjouterResultatAnterieur::class, $admis, $saisie)->fresh();
        $this->assertSame(['35.500', '40.00', 'Lycée de Kara'], [$resultat->valeur, $resultat->note_maximale, $resultat->etablissement_origine]);
        $this->assertNull($this->fait(AjouterResultatAnterieur::class, $admis, ['valeur' => ''] + $saisie)->fresh()->valeur);

        $this->erreurSur('valeur', fn () => $this->fait(AjouterResultatAnterieur::class, $admis, ['valeur' => '40.001'] + $saisie));
        $this->erreurSur('inscription', fn () => $this->fait(AjouterResultatAnterieur::class, $this->inscrit($this->classe()), $saisie));
    }

    /** SEC-003, SEC-004 : le droit vaut dans son périmètre, et préparer n'est pas valider. */
    public function test_un_delegue_reste_dans_son_perimetre(): void
    {
        [$sienne, $autre] = [$this->classe(), $this->classe()];
        $delegue = $this->delegue(Cible::sur($sienne), 'eleves.creer', 'eleves.modifier', 'eleves.changer_classe', 'eleves.consulter_historique');
        $motif = ['date_effet' => '2026-12-01', 'motif' => 'Option'];
        [$ici, $ailleurs] = [$this->inscrit($sienne), $this->inscrit($autre)];

        $preparee = app(PreparerInscription::class)->executer($delegue, Eleve::factory()->create(), $sienne);
        $this->interdit($delegue, PreparerInscription::class, Eleve::factory()->create(), $autre);
        $this->interdit($delegue, ChangerStatutInscription::class, $preparee, Statut::Annulee, 'Erreur');
        $this->interdit($delegue, ChangerClasse::class, $ici, $autre, $motif);
        $this->interdit($delegue, ChangerClasse::class, $ailleurs, $sienne, $motif);
        $this->interdit($delegue, EnregistrerDepart::class, $ici, ['date' => '2026-12-01', 'motif' => 'X']);
        $this->interdit($delegue, EnregistrerEleve::class, self::AMA, $ailleurs->eleve);
        $this->interdit($delegue, DemanderChangement::class, $ailleurs, $sienne, $motif);
        $demande = $this->fait(DemanderChangement::class, $ici, $autre, $motif);
        $this->interdit($delegue, TraiterDemande::class, $demande, StatutChangement::Validee);

        $this->assertCount(1, ParcoursEleve::pour($delegue, $ici->eleve));
        $this->assertThrows(fn () => ParcoursEleve::pour($delegue, $ailleurs->eleve), AuthorizationException::class);
        $this->assertSame(1, ChangementClasse::count());
    }

    public function test_chaque_operation_garde_son_motif_au_journal(): void
    {
        $this->fait(ChangerStatutInscription::class, $this->inscrit($this->classe()), Statut::Suspendue, 'Frais impayés');
        $trace = JournalAudit::latest('id')->first();

        $this->assertSame(['inscriptions.suspendre', 'Frais impayés', 'validee'], [$trace->operation, $trace->motif, $trace->ancienne_valeur['statut']]);
        $this->interdit(User::factory()->create()->assignRole('enseignant'), EnregistrerEleve::class, self::AMA);
    }
}
