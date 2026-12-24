<?php

namespace Tests\Feature\Actions;

use App\Actions\Deliberations\ValiderDeliberation;
use App\Actions\Notes\CorrigerNote;
use App\Actions\Notifications\ReglerNotification;
use App\Actions\Publication\ChangerEtatPublication;
use App\Actions\Publication\DemanderCorrection;
use App\Actions\Publication\PreparerPublication;
use App\Actions\Publication\PublierResultats;
use App\Actions\Publication\TelechargerRelevePublie;
use App\Actions\Publication\TraiterCorrection;
use App\Actions\Resultats\GenererClassement;
use App\Enums\Canal;
use App\Enums\Declencheur;
use App\Enums\Destinataire;
use App\Enums\EtatPublication;
use App\Enums\PerimetreClassement;
use App\Enums\ResultatOperation;
use App\Enums\StatutAnnee;
use App\Models\Appreciation;
use App\Models\DemandeCorrection;
use App\Models\Document;
use App\Models\Examen;
use App\Models\JournalAudit;
use App\Models\Notification;
use App\Models\ParametreNotification;
use App\Models\ParticipationEpreuve;
use App\Models\Publication;
use App\Models\ResultatPublie;
use App\Support\Autorisation\Cible;
use App\Support\Notifications\MesNotifications;
use Database\Seeders\NotificationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use RuntimeException;
use Tests\Concerns\PublieDesResultats;
use Tests\TestCase;

/** F-PUB-001 à 007, F-COM-001, F-COM-004, RB-PUB-001 à 009, RB-COM-001 à 006, décision 0015. */
class PublicationTest extends TestCase
{
    use PublieDesResultats, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerPublication();
    }

    private function enMaths(Examen $examen): ParticipationEpreuve
    {
        return $this->presence($examen->epreuves()->where('matiere_id', $this->maths->id)->sole(), $this->ama);
    }

    /** F-PUB-002 : une classe bloquée, et rien n'est publié. */
    public function test_une_classe_bloquee_empeche_toute_la_publication(): void
    {
        $this->examenClos([[$this->ama, '14', '11']]);
        $this->officialiser($this->periode);
        [$a, $b] = $this->fait(PreparerPublication::class, $this->periode, [$this->classeA->id, $this->classeB->id])->all();

        $this->assertSame([[], ['Les résultats ne sont pas validés.']], [$a->bloquants, $b->bloquants]);
        $this->assertSame(['Aucun classement pour ces résultats : le rang ne s’affichera pas.', 'Élèves sans appréciation générale : 1.'], $a->avertissements);
        $this->erreurSur('classes', fn () => $this->fait(PublierResultats::class, $this->periode, [$this->classeA->id, $this->classeB->id]));
        $this->assertSame([0, 0, 0], [Publication::count(), Document::count(), Notification::count()]);
    }

    /** U1 : le rang n'apparaît nulle part s'il n'est pas publié. */
    public function test_le_rang_se_montre_au_choix(): void
    {
        $this->trimestreValide();
        $this->fait(GenererClassement::class, $this->periode, PerimetreClassement::Classe, $this->classeA);
        $this->publier();
        $this->publier(options: ['avec_rang' => false]);

        [$avec, $sans] = ResultatPublie::orderBy('id')->get()->all();
        $this->assertSame([[1, 1], [null, null]], [[$avec->contenu['rang'], $avec->contenu['effectif']], [$sans->contenu['rang'], $sans->contenu['effectif']]]);
        $this->assertSame([true, false], Publication::orderBy('id')->get()->map(fn ($p) => $p->classes()->sole()->classement_id !== null)->all());
    }

    /** RB-PUB-005, RB-PUB-006 : une version plus ancienne ne réapparaît jamais. */
    public function test_suspendre_reprendre_et_retirer(): void
    {
        $this->trimestreValide();
        $this->publier();
        $publiee = $this->classePubliee($this->publier());
        $changer = fn (EtatPublication $vers, ?string $motif = null) => $this->fait(ChangerEtatPublication::class, $publiee, $vers, $motif);

        $this->erreurSur('motif', fn () => $changer(EtatPublication::Suspendue, ' '));
        $changer(EtatPublication::Suspendue, 'Erreur de barème');
        $this->assertSame([], $this->lues($this->compteAma));
        $changer(EtatPublication::Publiee);
        $this->assertSame(['12,714'], $this->lues($this->compteAma));
        // Une année clôturée n'empêche pas de cacher une erreur.
        $this->annee->forceFill(['statut' => StatutAnnee::Cloturee])->save();
        $changer(EtatPublication::Retiree, 'Mauvaise classe');
        $this->assertSame([], $this->lues($this->parentAma));
        $this->erreurSur('statut', fn () => $changer(EtatPublication::Publiee));

        $this->assertSame(['publiee', 'suspendue', 'reprise', 'retiree'], $publiee->operations()->orderBy('id')->get()->map(fn ($o) => $o->type->value)->all());
        $this->assertSame(['publication_resultat', 'resultat_suspendu', 'publication_resultat', 'resultat_suspendu'], $this->recues($this->compteAma));
        $this->assertSame(2, ResultatPublie::count());
    }

    public function test_une_publication_remplacee_ou_depassee_ne_se_reprend_pas(): void
    {
        $examen = $this->trimestreValide();
        $ancienne = $this->classePubliee($this->publier());
        $recente = $this->classePubliee($this->publier());
        $this->erreurSur('statut', fn () => $this->fait(ChangerEtatPublication::class, $ancienne, EtatPublication::Suspendue, 'Erreur'));

        $this->fait(ChangerEtatPublication::class, $recente, EtatPublication::Suspendue, 'Erreur');
        $this->fait(TraiterCorrection::class, $this->fait(DemanderCorrection::class, $this->enMaths($examen), '18', 'Total faux'), true);
        $this->erreurSur('calcul', fn () => $this->fait(ChangerEtatPublication::class, $recente, EtatPublication::Publiee));
    }

    /** F-PUB-005 : quelques élèves seulement. */
    public function test_publier_pour_un_groupe_d_eleves(): void
    {
        $esi = $this->inscrire($this->classeA);
        $this->examenClos([[$this->ama, '14', '11'], [$esi, '8', '8']]);
        $this->officialiser($this->periode);
        $this->erreurSur('inscriptions', fn () => $this->publier(options: ['inscriptions' => [$this->ama->id, $this->yao->id]]));
        $this->erreurSur('classes', fn () => $this->publier(options: ['inscriptions' => []]));

        $publiee = $this->classePubliee($this->publier(options: ['inscriptions' => [$this->ama->id]]));
        $this->assertTrue($publiee->groupe);
        $this->assertSame([$this->ama->id], $publiee->resultats()->pluck('inscription_id')->all());
    }

    /** RB-PUB-007 et U3. */
    public function test_une_note_publiee_ne_se_corrige_que_sur_demande(): void
    {
        $examen = $this->trimestreValide();
        $presence = $this->enMaths($examen);
        $this->erreurSur('note', fn () => $this->fait(DemanderCorrection::class, $presence, '18', 'Total faux'));
        $this->publier();
        $this->erreurSur('note', fn () => $this->fait(CorrigerNote::class, $presence, '18', 'Total faux'));

        $delegue = $this->delegue(Cible::sur($this->classeA), 'archives.corriger', 'notes.corriger');
        $this->erreurSur('valeur', fn () => app(DemanderCorrection::class)->executer($delegue, $presence, '14', 'Total faux'));
        $this->erreurSur('valeur', fn () => app(DemanderCorrection::class)->executer($delegue, $presence, '21', 'Total faux'));
        $demande = app(DemanderCorrection::class)->executer($delegue, $presence, '18', 'Total faux');
        $this->erreurSur('note', fn () => $this->fait(DemanderCorrection::class, $presence, '17', 'Encore'));
        $this->erreurSur('demande', fn () => app(TraiterCorrection::class)->executer($delegue, $demande, true));
        $this->assertStringContainsString('Demandes de correction en attente : 1.', $this->fait(PreparerPublication::class, $this->periode, [$this->classeA->id])->sole()->bloquants[0]);

        $this->erreurSur('motif', fn () => $this->fait(TraiterCorrection::class, $demande, false));
        $this->fait(TraiterCorrection::class, $demande, false, 'Copie vérifiée');
        $this->assertSame(['refusee', '14.00'], [DemandeCorrection::sole()->statut->value, $presence->note()->value('valeur')]);
        $this->erreurSur('demande', fn () => $this->fait(TraiterCorrection::class, $demande, true));
    }

    /** U5 : une famille dont rien n'a changé n'est pas dérangée. */
    public function test_seules_les_familles_concernees_sont_prevenues(): void
    {
        $esi = $this->inscrire($this->classeA);
        $compteEsi = $this->compteDe($esi);
        $examen = $this->examenClos([[$this->ama, '14', '11'], [$esi, '8', '8']]);
        $this->officialiser($this->periode);
        $this->publier();
        $this->fait(TraiterCorrection::class, $this->fait(DemanderCorrection::class, $this->enMaths($examen), '18', 'Total faux'), true);
        $this->officialiser($this->periode, null, 'Correction');
        $this->publier();

        $this->assertSame(['publication_resultat', 'resultat_modifie'], $this->recues($this->compteAma));
        $this->assertSame(['publication_resultat'], $this->recues($compteEsi));
    }

    public function test_les_decisions_se_publient_avec_l_annee(): void
    {
        $this->anneeValidee([[$this->ama, '14', '11']]);
        $this->enVigueur();
        $this->erreurSur('avec_decision', fn () => $this->publier(options: ['avec_decision' => true]));
        $deliberation = $this->deliberer();
        $this->erreurSur('classes', fn () => $this->publier($this->annee, options: ['avec_decision' => true]));
        $this->fait(ValiderDeliberation::class, $deliberation);
        $this->fait(ReglerNotification::class, Declencheur::DecisionProgression, Destinataire::Parent, true);

        $this->publier($this->annee, options: ['avec_decision' => true]);

        $contenu = ResultatPublie::sole()->contenu;
        $this->assertSame(['libelle' => 'Admis', 'niveau' => 'Cinquième', 'serie' => null], $contenu['decision']);
        $this->assertSame(['publication_resultat', 'decision_progression'], $this->recues($this->parentAma));
    }

    public function test_un_resultat_publie_est_fige(): void
    {
        $this->trimestreValide();
        $appreciation = Appreciation::factory()->create(['inscription_id' => $this->ama->id, 'periode_id' => $this->periode->id, 'annee_scolaire_id' => $this->annee->id, 'matiere_id' => null, 'texte' => 'Bon trimestre']);
        $this->publier();
        $appreciation->update(['texte' => 'Autre texte']);
        $publie = ResultatPublie::sole();

        $this->assertSame('Bon trimestre', $publie->contenu['appreciation']);
        $this->assertThrows(fn () => $publie->update(['contenu' => []]), LogicException::class);
    }

    /** Un examen se publie seul, sans relevé. */
    public function test_publier_un_examen(): void
    {
        $examen = $this->examenClos([[$this->ama, '14', '11']]);
        $this->officialiser($examen);
        $this->publier($examen);
        $publie = ResultatPublie::sole();

        $this->assertSame(['Composition', '12,714', null], [$publie->contenu['source'], $publie->contenu['moyenne'], $publie->document_id]);
        $this->erreurSur('document', fn () => app(TelechargerRelevePublie::class)->executer($this->compteAma, $publie->id));
    }

    /** RB-COM-003 et RB-COM-005. */
    public function test_une_notification_ne_dit_rien_du_resultat_et_son_echec_n_annule_rien(): void
    {
        $this->trimestreValide();
        $this->publier();
        $message = Notification::where('destinataire_id', $this->parentAma->id)->sole();
        $this->assertSame("Ama, {$this->periode->libelle} : les résultats sont disponibles.", $message->texte);

        Notification::creating(fn () => throw new RuntimeException('Panne'));
        $this->publier(classe: $this->classeB);
        $this->assertSame(['9,857'], $this->lues($this->compteYao));
        $this->assertSame(1, JournalAudit::where(['operation' => 'notifications.diffuser', 'resultat' => ResultatOperation::Echoue])->count());
    }

    public function test_l_ecole_choisit_qui_est_prevenu(): void
    {
        $this->trimestreValide();
        $this->fait(ReglerNotification::class, Declencheur::PublicationResultat, Destinataire::Eleve, false);
        $this->erreurSur('canal', fn () => $this->fait(ReglerNotification::class, Declencheur::PublicationResultat, Destinataire::Parent, true, Canal::Sms));
        $this->interdit($this->delegue(Cible::sur($this->classeA), 'notifications.configurer'), ReglerNotification::class, Declencheur::PublicationResultat, Destinataire::Eleve, true);
        $this->seed(NotificationsSeeder::class);
        $this->publier();

        $this->assertSame([[], ['publication_resultat']], [$this->recues($this->compteAma), $this->recues($this->parentAma)]);
        $this->assertSame(6, ParametreNotification::count());
    }

    public function test_chacun_lit_et_marque_seulement_ses_notifications(): void
    {
        $this->trimestreValide();
        $this->publier();
        $sienne = MesNotifications::pour($this->compteAma)->sole();
        MesNotifications::marquerLues($this->parentAma, $sienne->id);

        $this->assertSame([1, 1, 0], [MesNotifications::nonLues($this->compteAma), MesNotifications::nonLues($this->parentAma), MesNotifications::pour($this->proviseur)->count()]);
        MesNotifications::marquerLues($this->compteAma);
        $this->assertSame(0, MesNotifications::nonLues($this->compteAma));
    }
}
