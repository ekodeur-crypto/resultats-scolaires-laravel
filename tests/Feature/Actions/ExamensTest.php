<?php

namespace Tests\Feature\Actions;

use App\Actions\Eleves\ChangerClasse;
use App\Actions\Examens\AjouterParticipant;
use App\Actions\Examens\ChangerStatutExamen;
use App\Actions\Examens\ConfigurerClasses;
use App\Actions\Examens\ConfigurerMatiere;
use App\Actions\Examens\CreerExamen;
use App\Actions\Examens\DupliquerExamen;
use App\Actions\Examens\EnregistrerEpreuve;
use App\Actions\Examens\EnregistrerPresences;
use App\Actions\Examens\EnregistrerSession;
use App\Actions\Examens\EnregistrerTypeExamen;
use App\Actions\Examens\ModifierExamen;
use App\Actions\Examens\OrganiserRattrapage;
use App\Actions\Examens\RetirerEpreuve;
use App\Actions\Examens\RetirerParticipant;
use App\Actions\Examens\ValiderConfiguration;
use App\Enums\StatutExamen as Statut;
use App\Enums\StatutInscription;
use App\Enums\StatutParticipation;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\AssociationParentale;
use App\Models\ClasseAnnuelle;
use App\Models\Coefficient;
use App\Models\Enseignant;
use App\Models\Epreuve;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\Inscription;
use App\Models\MatiereEnseignee;
use App\Models\OperationExamen;
use App\Models\ParametresNotation;
use App\Models\ParentEleve;
use App\Models\Participation;
use App\Models\ParticipationEpreuve;
use App\Models\Periode;
use App\Models\TypeExamen;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\Cible;
use App\Support\Examens\ControleExamen;
use Database\Seeders\TypesExamensSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PrepareUnExamen;
use Tests\TestCase;

/** Examens, épreuves, participants, présences et rattrapages (F-EXA-001 à 007, RB-EXA-001 à 008, décision 0010). */
class ExamensTest extends TestCase
{
    use PrepareUnExamen, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerEcole();
    }

    private function statutPresence(Epreuve $epreuve, Inscription $inscription): ?string
    {
        return ParticipationEpreuve::query()->whereRelation('epreuveClasse', 'epreuve_id', $epreuve->id)
            ->whereRelation('participation', 'inscription_id', $inscription->id)->sole()->statut?->value;
    }

    private function statutParticipation(Examen $examen, Inscription $inscription): StatutParticipation
    {
        return Participation::query()->findOrFail($this->participation($examen, $inscription))->statut;
    }

    /** F-EXA-001 : devoir et composition comptent autant, sauf si l'école en décide autrement. */
    public function test_les_types_ont_le_meme_poids_au_depart_et_l_ecole_en_ajoute(): void
    {
        $this->seed(TypesExamensSeeder::class);
        $this->seed(TypesExamensSeeder::class);
        $this->assertSame(['1.00'], TypeExamen::query()->whereIn('code', ['DEV', 'COMPO'])->get()->pluck('coefficient_defaut')->unique()->all());
        $this->assertSame(6, TypeExamen::query()->where('code', '!=', $this->type->code)->count() + 1);

        $type = $this->fait(EnregistrerTypeExamen::class, ['code' => 'oral', 'libelle' => 'Grand oral', 'coefficient_defaut' => '1,5', 'regle_rattrapage_defaut' => 'meilleure_note']);
        $this->erreurSur('code', fn () => $this->fait(EnregistrerTypeExamen::class, ['code' => 'Oral', 'libelle' => 'Autre']));
        $this->erreurSur('coefficient_defaut', fn () => $this->fait(EnregistrerTypeExamen::class, ['code' => 'X', 'libelle' => 'X', 'coefficient_defaut' => '0']));

        $this->type = $type;
        $examen = $this->creer();
        $this->assertSame(['ORAL-T1-01', '1.50', 'meilleure_note'], [$examen->code, $examen->fresh()->coefficient, $examen->regle_rattrapage->value]);
        $this->fait(EnregistrerTypeExamen::class, ['code' => 'ORAL', 'libelle' => 'Grand oral', 'actif' => false], $type);
        $this->erreurSur('type', fn () => $this->creer());
        $this->assertSame('1.50', $examen->fresh()->coefficient);
    }

    public function test_un_examen_incorrect_est_refuse(): void
    {
        $this->erreurSur('date_debut', fn () => $this->creer(['date_debut' => '2026-08-31']));
        $this->erreurSur('date_debut', fn () => $this->creer(['date_fin' => '2026-12-19']));
        $this->erreurSur('classes', fn () => $this->creer(['classes' => []]));
        $this->erreurSur('classes.0', fn () => $this->creer(['classes' => [ClasseAnnuelle::factory()->create()->id]]));
        $this->erreurSur('coefficient', fn () => $this->creer(['coefficient' => '0']));
        $this->erreurSur('matieres', fn () => $this->creer(['matieres' => [999]]));
        $this->classeB->update(['statut' => 'fermee']);
        $this->erreurSur('classes', fn () => $this->creer());
        ParametresNotation::query()->where('est_courante', true)->sole()->update(['est_courante' => false]);
        $this->erreurSur('notation', fn () => $this->creer(['classes' => [$this->classeA->id]]));
        $this->assertSame(0, Examen::count());

        $this->annee->update(['statut' => 'cloturee']);
        $this->erreurSur('annee', fn () => $this->creer());
    }

    /** RB-EXA-003. */
    public function test_une_configuration_incomplete_ne_se_valide_pas(): void
    {
        $svt = $this->enseigner(null, 'SVT');
        $examen = $this->creer();
        $this->epreuve($examen, $this->maths, ['date' => null]);
        $this->epreuve($examen, $this->francais, ['classes' => [$this->classeA->id]]);

        $this->erreurSur('configuration', fn () => $this->fait(ValiderConfiguration::class, $examen));
        $manques = implode(' ', ControleExamen::manques($examen->fresh()));

        foreach (["6e A, {$svt->libelle} : aucun coefficient", "6e B, {$svt->libelle} : aucune épreuve", "6e B, {$this->francais->libelle} : aucune épreuve", 'aucune date'] as $attendu) {
            $this->assertStringContainsString($attendu, $manques);
        }

        $this->assertStringNotContainsString("6e A, {$this->francais->libelle}", $manques);
        $this->erreurSur('statut', fn () => $this->fait(ChangerStatutExamen::class, $examen, Statut::Ouvert));

        // La matière retirée de cet examen seulement ne bloque plus.
        foreach ([$this->classeA, $this->classeB] as $classe) {
            $this->fait(ConfigurerMatiere::class, $examen, $classe, $svt, ['active' => false]);
        }
        $this->assertStringNotContainsString($svt->libelle, implode(' ', ControleExamen::manques($examen->fresh())));
    }

    public function test_les_passages_d_etat_sont_limites_et_un_examen_clos_ne_se_rouvre_pas(): void
    {
        $permis = ['brouillon' => ['annule'], 'valide' => ['ouvert', 'annule'], 'ouvert' => ['clos'], 'clos' => [], 'annule' => []];

        foreach ($permis as $depart => $arrivees) {
            foreach (Statut::cases() as $arrivee) {
                $examen = $this->creer();
                $this->epreuve($examen, $this->maths);
                $this->epreuve($examen, $this->francais);
                $examen->update(['statut' => $depart, 'configuration_validee_le' => now()]);
                $changer = fn () => $this->fait(ChangerStatutExamen::class, $examen, $arrivee, 'Motif');

                in_array($arrivee->value, $arrivees, true)
                    ? $this->assertSame($arrivee, $changer()->statut)
                    : $this->erreurSur(in_array($depart, ['clos', 'annule'], true) ? 'examen' : 'statut', $changer);
            }
        }

        $clos = Examen::query()->where('statut', Statut::Clos)->firstOrFail();
        $this->erreurSur('examen', fn () => $this->fait(ModifierExamen::class, $clos, ['intitule' => 'Autre'], 'Motif'));
        $this->erreurSur('examen', fn () => $this->fait(AjouterParticipant::class, $clos, $this->ama, 'Motif'));
        $this->erreurSur('motif', fn () => $this->fait(ChangerStatutExamen::class, $this->creer(), Statut::Annule));
    }

    /** RB-EXA-008. */
    public function test_un_changement_apres_l_ouverture_demande_un_motif_et_une_nouvelle_validation(): void
    {
        [$examen, $epreuve] = $this->ouvert();
        $this->erreurSur('motif', fn () => $this->fait(ModifierExamen::class, $examen, ['intitule' => 'Compo 1']));

        $this->fait(ModifierExamen::class, $examen, ['intitule' => 'Compo 1'], 'Coquille');
        $this->fait(EnregistrerEpreuve::class, $examen, ['duree_minutes' => 90], $epreuve, 'Horaire');
        $this->assertNotNull($examen->fresh()->configuration_validee_le, 'Un intitulé ou une durée ne change pas les résultats.');

        $this->fait(ConfigurerMatiere::class, $examen, $this->classeA, $this->maths, ['coefficient' => '5'], 'Erreur de coefficient');
        $this->assertSame([Statut::Ouvert, null], [$examen->fresh()->statut, $examen->fresh()->configuration_validee_le]);
        $trace = OperationExamen::query()->latest('id')->firstOrFail();
        $this->assertSame(['Erreur de coefficient', '5.00', $this->proviseur->id], [$trace->motif, $trace->changements[0]['coefficient'], $trace->user_id]);
        $this->assertStringContainsString('validez-la de nouveau', implode(' ', ControleExamen::blocages($examen->fresh())));

        $this->fait(ValiderConfiguration::class, $examen);
        $this->assertSame(Statut::Ouvert, $examen->fresh()->statut);
        $this->assertNotNull($examen->fresh()->configuration_validee_le);

        $traces = OperationExamen::count();
        $this->fait(ConfigurerMatiere::class, $examen, $this->classeA, $this->maths, ['coefficient' => '5,00'], 'Rien de neuf');
        $this->assertSame($traces, OperationExamen::count());
    }

    public function test_modifier_un_examen_valide_le_remet_en_brouillon(): void
    {
        $examen = $this->creer();
        $this->epreuve($examen, $this->maths);
        $this->epreuve($examen, $this->francais);
        $this->fait(ValiderConfiguration::class, $examen);
        $this->fait(ModifierExamen::class, $examen, ['coefficient' => '2,5']);

        $this->assertSame([Statut::Brouillon, null, '2.50'], array_values($examen->fresh()->only(['statut', 'configuration_validee_le', 'coefficient'])));
    }

    public function test_une_epreuve_ou_une_session_incoherente_est_refusee(): void
    {
        $examen = $this->creer();
        $autre = $this->creer();
        $session = $this->fait(EnregistrerSession::class, $autre, ['libelle' => 'Lundi', 'date' => '2026-12-07']);
        $sienne = $this->fait(EnregistrerSession::class, $examen, ['libelle' => 'Lundi', 'date' => '2026-12-07']);

        $this->erreurSur('date', fn () => $this->fait(EnregistrerSession::class, $examen, ['libelle' => 'Mardi', 'date' => '2026-12-13']));
        $this->erreurSur('heure_fin', fn () => $this->fait(EnregistrerSession::class, $examen, ['libelle' => 'Mardi', 'date' => '2026-12-08', 'heure_debut' => '10:00', 'heure_fin' => '09:00']));
        $this->erreurSur('session_examen_id', fn () => $this->epreuve($examen, $this->maths, ['session_examen_id' => $session->id]));
        $this->erreurSur('date', fn () => $this->epreuve($examen, $this->maths, ['session_examen_id' => $sienne->id, 'date' => '2026-12-08']));
        $this->erreurSur('date', fn () => $this->epreuve($examen, $this->maths, ['date' => '2026-12-13']));
        $this->erreurSur('poids', fn () => $this->epreuve($examen, $this->maths, ['poids' => '0']));
        $this->erreurSur('classes', fn () => $this->epreuve($examen, $this->maths, ['classes' => [ClasseAnnuelle::factory()->create()->id]]));
        $this->sur20->update(['actif' => false]);
        $this->erreurSur('bareme_id', fn () => $this->epreuve($examen, $this->maths));
        $this->assertSame(0, Epreuve::count());
    }

    /** F-EXA-004, RB-EXA-004. */
    public function test_la_liste_des_participants_suit_les_inscriptions_jusqu_a_l_ouverture(): void
    {
        [$suspendu, $partant, $retire] = [$this->inscrire($this->classeA), $this->inscrire($this->classeA), $this->inscrire($this->classeA)];
        $suspendu->update(['statut' => StatutInscription::Suspendue]);
        $examen = $this->creer();
        $this->epreuve($examen, $this->maths);
        $this->epreuve($examen, $this->francais);
        $this->fait(ValiderConfiguration::class, $examen);
        $this->assertSame(4, $examen->participations()->count());

        $this->fait(RetirerParticipant::class, Participation::findOrFail($this->participation($examen, $retire)), 'Exclusion');
        $partant->update(['statut' => StatutInscription::Terminee]);
        $this->fait(ChangerClasse::class, $this->yao, $this->classeA, ['date_effet' => '2026-12-09', 'motif' => 'Option']);
        $arrivant = $this->inscrire($this->classeB);
        $this->fait(ChangerStatutExamen::class, $examen, Statut::Ouvert);

        $actifs = $examen->participations()->where('statut', 'active')->orderBy('inscription_id')->get();
        $this->assertSame([$this->ama->id, $this->yao->id, $arrivant->id], $actifs->pluck('inscription_id')->all());
        $this->assertSame($this->classeA->id, $actifs[1]->classe_annuelle_id);
        $this->assertSame(6, ParticipationEpreuve::count());

        // Après l'ouverture : la classe de l'examen reste, un nouvel inscrit n'entre pas tout seul (RB-ELE-007).
        $this->fait(ChangerClasse::class, $this->yao, $this->classeB, ['date_effet' => '2026-12-10', 'motif' => 'Retour']);
        $this->inscrire($this->classeB);
        $this->fait(ConfigurerMatiere::class, $examen, $this->classeA, $this->maths, ['coefficient' => '5'], 'Erreur');
        $this->fait(ValiderConfiguration::class, $examen);
        $this->assertSame(3, $examen->participations()->where('statut', 'active')->count());
        $this->assertSame($this->classeA->id, $actifs[1]->fresh()->classe_annuelle_id);

        // Sans inscription validée : seulement sur autorisation, avec un motif.
        $this->erreurSur('motif', fn () => $this->fait(AjouterParticipant::class, $examen, $suspendu, ' '));
        $this->fait(AjouterParticipant::class, $examen, $suspendu, 'Accord du proviseur');
        $this->erreurSur('eleve', fn () => $this->fait(AjouterParticipant::class, $examen, $suspendu, 'Encore'));
        $this->assertSame(8, ParticipationEpreuve::count());
        $annule = Inscription::factory()->annulee()->create(['classe_annuelle_id' => $this->classeA->id]);
        $this->erreurSur('eleve', fn () => $this->fait(AjouterParticipant::class, $examen, $annule, 'Motif'));
        $this->erreurSur('eleve', fn () => $this->fait(AjouterParticipant::class, $examen, Inscription::factory()->validee()->create(), 'Motif'));
    }

    public function test_une_classe_retiree_puis_remise_retrouve_ses_eleves(): void
    {
        [$examen, $epreuve] = $this->ouvert();
        $this->fait(ConfigurerClasses::class, $examen, [$this->classeA->id], 'Erreur');
        $this->assertSame(StatutParticipation::Retiree, $this->statutParticipation($examen, $this->yao));
        $this->assertSame(1, $epreuve->classes()->where('active', true)->count());

        $this->fait(ConfigurerClasses::class, $examen, [$this->classeA->id, $this->classeB->id], 'Retour');
        $this->assertSame(StatutParticipation::Active, $this->statutParticipation($examen, $this->yao));
        $this->erreurSur('configuration', fn () => $this->fait(ValiderConfiguration::class, $examen));
        $this->fait(EnregistrerEpreuve::class, $examen, ['classes' => [$this->classeA->id, $this->classeB->id]], $epreuve, 'Retour');
        $this->assertSame(2, $epreuve->classes()->where('active', true)->count());
    }

    /** F-EXA-007, RB-NOT-004 à 006. */
    public function test_les_presences_se_relevent_une_fois_l_epreuve_passee(): void
    {
        [$examen, $maths] = $this->ouvert();
        $future = $this->epreuveFuture($examen);
        $this->assertNull($this->statutPresence($maths, $this->ama), 'Pas encore relevé : ni absent, ni zéro.');

        $this->erreurSur('presences.'.$this->participation($examen, $this->ama).'.justification', fn () => $this->relever($maths, $this->ama, 'absence_justifiee'));
        $this->erreurSur('presences', fn () => $this->relever($maths, $this->ama, 'rattrapage_prevu'));
        $this->erreurSur('epreuve', fn () => $this->relever($future, $this->ama, 'present'));
        $this->relever($maths, $this->ama, 'absence_justifiee', 'Certificat médical');
        $this->relever($maths, $this->yao, 'dispense');
        $this->assertSame(['absence_justifiee', 'dispense'], [$this->statutPresence($maths, $this->ama), $this->statutPresence($maths, $this->yao)]);

        $this->erreurSur('presences', fn () => $this->fait(EnregistrerPresences::class, $maths, [
            $this->participation($examen, $this->ama) => ['statut' => 'present'],
            999 => ['statut' => 'present'],
        ]));
        $this->assertSame('absence_justifiee', $this->statutPresence($maths, $this->ama));
    }

    private function epreuveFuture(Examen $examen): Epreuve
    {
        return $this->fait(EnregistrerEpreuve::class, $examen, ['matiere_id' => $this->maths->id, 'libelle' => 'Oral', 'date' => '2026-12-11'], null, 'Oubli');
    }

    public function test_la_cloture_attend_les_presences_et_les_feuilles_verrouillees(): void
    {
        [$examen, $maths, $francais] = $this->ouvert();
        $clore = fn () => $this->fait(ChangerStatutExamen::class, $examen, Statut::Clos);

        foreach ([$maths, $francais] as $epreuve) {
            $this->relever($epreuve, $this->ama, 'present');
        }
        $this->relever($maths, $this->yao, 'present');
        $this->erreurSur('configuration', $clore);
        $this->relever($francais, $this->yao, 'absence_injustifiee');
        $this->erreurSur('configuration', $clore);

        foreach ([$maths, $francais] as $epreuve) {
            $epreuve->classes->each(fn (EpreuveClasse $f) => $this->verrouiller($f, 'Copies perdues'));
        }
        $this->assertSame(Statut::Clos, $clore()->statut);
        $this->erreurSur('examen', fn () => $this->relever($francais, $this->yao, 'present'));
    }

    /** F-EXA-005, RB-EXA-006 : possible dans un devoir comme dans un examen, jamais obligatoire. */
    public function test_un_rattrapage_garde_la_premiere_epreuve(): void
    {
        [$examen, $maths, $francais] = $this->ouvert();
        $rattraper = fn (array $d = [], ?Epreuve $e = null) => fn () => $this->fait(OrganiserRattrapage::class, $e ?? $maths, ['participations' => [$this->participation($examen, $this->ama)], 'date' => '2026-12-21', ...$d]);

        $this->relever($maths, $this->yao, 'present');
        $this->erreurSur('regle_rattrapage', $rattraper());
        $this->fait(ModifierExamen::class, $examen, ['regle_rattrapage' => 'meilleure_note'], 'Rattrapage accordé');
        $this->fait(ValiderConfiguration::class, $examen);
        $this->erreurSur('participations', $rattraper());

        $this->relever($maths, $this->ama, 'absence_justifiee', 'Certificat');
        $this->erreurSur('date', $rattraper(['date' => '2026-11-30']));
        $rattrapage = $rattraper()();
        $this->assertSame([$maths->id, '20.00', 'Rattrapage : '.$maths->libelle], [$rattrapage->epreuve_initiale_id, $rattrapage->fresh()->note_maximale, $rattrapage->libelle]);
        $this->assertSame('absence_justifiee', $this->statutPresence($maths, $this->ama));
        $this->assertNull($this->statutPresence($rattrapage, $this->ama));
        $this->assertSame(1, ParticipationEpreuve::query()->whereRelation('epreuveClasse', 'epreuve_id', $rattrapage->id)->count());
        $this->assertNotNull($examen->fresh()->configuration_validee_le);

        $this->erreurSur('participations', $rattraper());
        $this->erreurSur('epreuve', $rattraper([], $rattrapage));
        $this->erreurSur('epreuve', fn () => $this->fait(RetirerEpreuve::class, $maths, 'Motif'));
        $this->erreurSur('regle_rattrapage', fn () => $this->fait(ModifierExamen::class, $examen, ['regle_rattrapage' => null], 'Motif'));

        // Absent aussi au rattrapage : seconde tentative possible, tout reste.
        $this->travelTo('2026-12-21 18:00:00');
        $this->relever($rattrapage, $this->ama, 'absence_injustifiee');
        $second = $rattraper(['date' => '2027-01-08'])();
        $this->fait(EnregistrerEpreuve::class, $examen, ['date' => '2027-01-09'], $second, 'Salle prise');
        $this->assertSame(2, $maths->rattrapages()->count());
        $this->assertSame('absence_injustifiee', $this->statutPresence($rattrapage, $this->ama));
        $this->assertSame(2, $francais->classes()->count());
    }

    /** F-ANN-002 : dans une autre année, avec les coefficients de cette année-là. */
    public function test_un_examen_se_duplique_sans_ses_dates_ni_ses_eleves(): void
    {
        [$source, $maths] = $this->ouvert(['coefficient' => '2', 'classes' => [$this->classeA->id]]);
        $this->fait(ConfigurerMatiere::class, $source, $this->classeA, $this->maths, ['coefficient' => '9'], 'Exception');
        $dates = ['intitule' => 'Composition 2', 'date_debut' => '2026-12-14', 'date_fin' => '2026-12-18'];

        $copie = $this->fait(DupliquerExamen::class, $source, $this->periode, $dates);
        $this->assertSame(['COMPO-T1-02', Statut::Brouillon, '2.00'], [$copie->code, $copie->statut, $copie->fresh()->coefficient]);
        $this->assertSame('4.00', $copie->matieres()->where('matiere_id', $this->maths->id)->sole()->coefficient);
        $this->assertSame([2, 0], [$copie->epreuves()->whereNull('date')->count(), $copie->participations()->count()]);
        $this->assertSame('2026-12-01', $maths->fresh()->date->toDateString());

        $suivante = AnneeScolaire::factory()->create(['intitule' => '2027-2028']);
        $periode = Periode::factory()->create(['annee_scolaire_id' => $suivante->id, 'date_debut' => '2027-09-01', 'date_fin' => '2027-12-18']);
        $this->erreurSur('classes', fn () => $this->fait(DupliquerExamen::class, $source, $periode, ['intitule' => 'Compo', 'date_debut' => '2027-12-01', 'date_fin' => '2027-12-10']));

        $ouverte = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $suivante->id, 'classe_id' => $this->classeA->classe_id, 'niveau_id' => $this->classeA->niveau_id]);
        $enseignee = MatiereEnseignee::factory()->create(['annee_scolaire_id' => $suivante->id, 'niveau_id' => $this->classeA->niveau_id, 'matiere_id' => $this->maths->id]);
        Coefficient::factory()->create(['matiere_enseignee_id' => $enseignee->id, 'valeur' => '6', 'applicable_du' => '2027-09-01']);
        $reprise = $this->fait(DupliquerExamen::class, $source, $periode, ['intitule' => 'Compo', 'date_debut' => '2027-12-01', 'date_fin' => '2027-12-10']);
        $this->assertSame([$suivante->id, $ouverte->id], [$reprise->annee_scolaire_id, $reprise->classes()->sole()->classe_annuelle_id]);
        $this->assertSame(['6.00', $this->maths->id], [$reprise->matieres()->sole()->coefficient, $reprise->epreuves()->sole()->matiere_id]);
    }

    /** SEC-003 : un droit sur une classe ne permet pas de configurer un examen qui en touche deux. */
    public function test_un_delegue_reste_dans_ses_classes(): void
    {
        [$commun, $maths] = $this->ouvert();
        $delegue = $this->delegue(Cible::sur($this->classeA), 'examens.creer', 'examens.modifier', 'examens.cloturer', 'examens.configurer_sessions', 'examens.definir_participants', 'examens.enregistrer_absences', 'examens.creer_rattrapage');
        $donnees = ['intitule' => 'Devoir', 'date_debut' => '2026-12-01', 'date_fin' => '2026-12-12'];

        $sien = app(CreerExamen::class)->executer($delegue, $this->periode, $this->type, [...$donnees, 'classes' => [$this->classeA->id]]);
        app(ModifierExamen::class)->executer($delegue, $sien, ['intitule' => 'Devoir 1']);
        $this->interdit($delegue, CreerExamen::class, $this->periode, $this->type, [...$donnees, 'classes' => [$this->classeA->id, $this->classeB->id]]);
        $this->interdit($delegue, ConfigurerClasses::class, $sien, [$this->classeA->id, $this->classeB->id]);
        $this->interdit($delegue, EnregistrerTypeExamen::class, ['code' => 'X', 'libelle' => 'X']);

        $this->interdit($delegue, ModifierExamen::class, $commun, ['intitule' => 'X'], 'Motif');
        $this->interdit($delegue, EnregistrerSession::class, $commun, ['libelle' => 'X', 'date' => '2026-12-02'], null, 'Motif');
        $this->interdit($delegue, RetirerEpreuve::class, $maths, 'Motif');
        $this->interdit($delegue, ChangerStatutExamen::class, $commun, Statut::Clos);
        $this->interdit($delegue, RetirerParticipant::class, Participation::findOrFail($this->participation($commun, $this->yao)), 'Motif');
        $this->interdit($delegue, AjouterParticipant::class, $commun, $this->inscrire($this->classeB), 'Motif');

        $lignes = fn (Inscription ...$i): array => collect($i)->mapWithKeys(fn (Inscription $x): array => [$this->participation($commun, $x) => ['statut' => 'present']])->all();
        app(EnregistrerPresences::class)->executer($delegue, $maths, $lignes($this->ama));
        $this->interdit($delegue, EnregistrerPresences::class, $maths, $lignes($this->ama, $this->yao));

        // Un périmètre sur l'examen entier ouvre celui-là, et lui seul (MP-001 § 5.1).
        $surveillant = $this->delegue(Cible::sur($commun), 'examens.modifier');
        app(ModifierExamen::class)->executer($surveillant, $commun, ['intitule' => 'Compo'], 'Coquille');
        $this->interdit($surveillant, ModifierExamen::class, $sien, ['intitule' => 'X']);
        $autreClasse = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $this->annee->id, 'niveau_id' => $this->classeA->niveau_id]);
        $this->interdit($surveillant, ConfigurerClasses::class, $commun, [$this->classeA->id, $this->classeB->id, $autreClasse->id], 'Motif');
    }

    /** MP-001 § 3.7, AUT-003 et AUT-005 côté examens. */
    public function test_chacun_ne_consulte_que_les_examens_qui_le_concernent(): void
    {
        [$ouvert] = $this->ouvert(['classes' => [$this->classeA->id]]);
        $this->creer();
        [$autre] = $this->ouvert(['classes' => [$this->classeB->id]]);
        $visibles = fn (User $u): array => Autorisation::limiter(Examen::query(), $u->fresh(), 'examens.consulter')->orderBy('id')->pluck('id')->all();

        $eleve = User::factory()->create()->assignRole('eleve');
        $this->ama->eleve->update(['user_id' => $eleve->id]);
        $parent = User::factory()->create()->assignRole('parent');
        AssociationParentale::factory()->create(['eleve_id' => $this->yao->eleve_id, 'parent_id' => ParentEleve::factory()->create(['user_id' => $parent->id])->id]);
        [$enseignant, $ailleurs] = User::factory(2)->create()->each(fn (User $u) => $u->assignRole('enseignant'))->all();

        foreach ([[$enseignant, $this->maths->id], [$ailleurs, $this->enseigner('1', 'Anglais')->id]] as [$compte, $matiere]) {
            Affectation::factory()->create(['enseignant_id' => Enseignant::factory()->create(['user_id' => $compte->id])->id, 'classe_annuelle_id' => $this->classeA->id, 'matiere_id' => $matiere]);
        }

        $this->assertSame([$ouvert->id], $visibles($eleve));
        $this->assertSame([$autre->id], $visibles($parent));
        $this->assertSame([$ouvert->id], $visibles($enseignant));
        $this->assertSame([], $visibles($ailleurs));
        $this->assertCount(3, $visibles($this->proviseur));
        $this->interdit($enseignant, ModifierExamen::class, $ouvert, ['intitule' => 'X'], 'Motif');

        $this->fait(RetirerParticipant::class, Participation::findOrFail($this->participation($ouvert, $this->ama)), 'Exclusion');
        $this->assertSame([], $visibles($eleve));
    }

    public function test_la_base_refuse_les_melanges(): void
    {
        [$examen, $maths] = $this->ouvert(['classes' => [$this->classeA->id]]);
        $autre = $this->creer();

        $this->assertThrows(fn () => $examen->replicate()->save(), QueryException::class);
        $this->assertThrows(fn () => $examen->update(['periode_id' => Periode::factory()->create()->id]), QueryException::class);
        $this->assertThrows(fn () => $maths->update(['epreuve_initiale_id' => $this->epreuve($autre, $this->maths)->id]), QueryException::class);
        $this->assertThrows(fn () => $maths->classes()->sole()->update(['classe_annuelle_id' => $this->classeB->id]), QueryException::class);
        $this->assertThrows(fn () => $examen->participations()->sole()->update(['inscription_id' => Inscription::factory()->validee()->create()->id]), QueryException::class);
    }
}
