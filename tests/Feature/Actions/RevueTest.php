<?php

namespace Tests\Feature\Actions;

use App\Actions\AnneesScolaires\ActiverAnnee;
use App\Actions\Deliberations\ValiderDeliberation;
use App\Actions\Documents\GenererReleves;
use App\Actions\Examens\DupliquerExamen;
use App\Actions\Notes\CorrigerNote;
use App\Actions\Publication\ChangerEtatPublication;
use App\Actions\Publication\DemanderCorrection;
use App\Actions\Publication\PublierResultats;
use App\Actions\Publication\TraiterCorrection;
use App\Enums\EtatPublication;
use App\Enums\EtatResultat;
use App\Enums\OperationCritique;
use App\Models\Coefficient;
use App\Models\CorrectionNote;
use App\Models\Examen;
use App\Models\ParticipationEpreuve;
use App\Models\Publication;
use App\Models\ReglageSauvegarde;
use App\Models\Sauvegarde;
use App\Models\TypeExamen;
use App\Support\Resultats\ControleCalcul;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Concerns\PublieDesResultats;
use Tests\Concerns\UtiliseDesSauvegardes;
use Tests\TestCase;

/** Problèmes trouvés à la revue du back de la version 1.0, chacun reproduit. */
class RevueTest extends TestCase
{
    use PublieDesResultats, RefreshDatabase, UtiliseDesSauvegardes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerPublication();
        $this->preparerSauvegardes();
    }

    private function enMaths(Examen $examen): ParticipationEpreuve
    {
        return $this->presence($examen->epreuves()->where('matiere_id', $this->maths->id)->sole(), $this->ama);
    }

    /** RB-PUB-001, RB-DOC-001 : une note corrigée dans un trimestre rend aussi l'année dépassée. */
    public function test_une_annee_calculee_sur_un_trimestre_depasse_ne_se_publie_pas(): void
    {
        $examen = $this->examenClos([[$this->ama, '14', '11']]);
        $this->officialiser($this->periode);
        $annuel = $this->officialiser($this->annee);
        $this->assertFalse(ControleCalcul::perime($annuel));

        $this->fait(CorrigerNote::class, $this->enMaths($examen), '18', 'Total faux');

        $this->assertTrue(ControleCalcul::perime($annuel));
        $this->erreurSur('classes', fn () => $this->publier($this->annee));
        $this->erreurSur('calcul', fn () => $this->fait(GenererReleves::class, $this->annee, $this->classeA));
        // Recalculer l'année sans refaire le trimestre redonnerait la même moyenne.
        $this->erreurSur('calcul', fn () => $this->calculer($this->annee, null, 'Correction'));

        $this->officialiser($this->periode, null, 'Correction');
        $this->officialiser($this->annee, null, 'Correction');
        $this->publier($this->annee);
        $this->assertSame(1, Publication::count());
    }

    /** Décision 0017 : une matière de coefficient 0 ne compte pas, même quand il lui manque une note. */
    public function test_une_note_manquante_au_coefficient_zero_ne_bloque_pas_la_moyenne(): void
    {
        Coefficient::query()->whereRelation('matiereEnseignee', 'matiere_id', $this->francais->id)->toBase()->update(['valeur' => '0']);
        [$examen, $maths, $francais] = $this->ouvert(['classes' => [$this->classeA->id]]);
        $this->relever($francais, $this->ama, 'present');
        $this->noter($maths, $this->ama, '14');
        $this->clore($examen, 'Copie perdue');
        $resultat = $this->resultat($this->calculer($examen));

        $this->assertSame([EtatResultat::Complet, '14'], [$resultat->etat, $resultat->moyenne_exacte]);
        $this->assertSame(EtatResultat::Bloque, $resultat->matieres()->where('matiere_id', $this->francais->id)->sole()->etat);
    }

    /** RB-NOT-011 : la demande portait sur une note qui n'existe plus. */
    public function test_une_demande_ancienne_n_ecrase_pas_une_note_corrigee_depuis(): void
    {
        $presence = $this->enMaths($this->trimestreValide());
        $publiee = $this->classePubliee($this->publier());
        $demande = $this->fait(DemanderCorrection::class, $presence, '18', 'Total faux');
        $this->fait(ChangerEtatPublication::class, $publiee, EtatPublication::Retiree, 'Mauvaise classe');
        $this->fait(CorrigerNote::class, $presence, '16', 'Copie relue');

        $this->erreurSur('demande', fn () => $this->fait(TraiterCorrection::class, $demande, true));
        $this->assertSame('16.00', $presence->note()->value('valeur'));
        $this->fait(TraiterCorrection::class, $demande, false, 'Déjà corrigée');
    }

    /** RB-PUB-007 : la publication arrive entre le contrôle et l'écriture. */
    public function test_une_note_publiee_pendant_sa_correction_ne_change_pas(): void
    {
        $presence = $this->enMaths($this->trimestreValide());
        $faite = false;
        Event::listen(TransactionBeginning::class, function () use (&$faite): void {
            if (! $faite) {
                $faite = true;
                $this->publier();
            }
        });

        $this->erreurSur('note', fn () => $this->fait(CorrigerNote::class, $presence, '18', 'Total faux'));
        $this->assertSame([true, 0], [$faite, CorrectionNote::count()]);
    }

    /** Décision 0017 : la copie garde la nature réglée sur l'examen, pas celle de son type. */
    public function test_la_copie_d_un_examen_garde_sa_nature(): void
    {
        [$source] = $this->ouvert();
        $source->forceFill(['nature' => 'classe'])->save();
        $copie = $this->fait(DupliquerExamen::class, $source, $this->periode, ['intitule' => 'Devoir 2', 'date_debut' => '2026-12-14', 'date_fin' => '2026-12-18']);

        $this->assertSame('composition', TypeExamen::query()->find($source->type_examen_id)->nature->value);
        $this->assertSame('classe', $copie->fresh()->nature->value);
    }

    /** Sans ce verrou, publier et générer en même temps créent deux fois la même version d'un relevé. */
    public function test_publier_verrouille_la_classe_avant_toute_lecture(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->markTestSkipped('SQLite n’a pas de verrou de ligne : une seule écriture à la fois.');
        }

        $this->trimestreValide();
        $requetes = [];
        DB::listen(function ($requete) use (&$requetes): void {
            $requetes[] = $requete->sql;
        });
        $this->fait(PublierResultats::class, $this->periode, [$this->classeA->id]);
        $verrous = array_keys(array_filter($requetes, fn (string $r): bool => str_contains($r, 'for update') && str_contains($r, 'classes_annuelles')));
        $annee = array_key_first(array_filter($requetes, fn (string $r): bool => str_contains($r, 'for update') && str_contains($r, 'annees_scolaires')));

        $this->assertSame($annee + 1, $verrous[0] ?? null);
    }

    /** RB-SAU-002 : une opération refusée ne prend pas la place d'une sauvegarde utile. */
    public function test_une_operation_refusee_ne_cree_pas_de_sauvegarde(): void
    {
        ReglageSauvegarde::factory()->create(['operations' => [OperationCritique::ActivationAnnee, OperationCritique::ValidationDecisions]]);
        $this->anneeValidee([[$this->ama, '14', '11']]);
        $this->enVigueur([]);
        $deliberation = $this->deliberer();

        $this->erreurSur('annee', fn () => $this->fait(ActiverAnnee::class, $this->annee));
        $this->erreurSur("decisions.{$this->decision()->id}.decision", fn () => $this->fait(ValiderDeliberation::class, $deliberation));
        $this->assertSame(0, Sauvegarde::count());

        $this->fait(ValiderDeliberation::class, $deliberation, [$this->decision()->id => ['type_decision_id' => $this->redoublant->id]]);
        $this->assertSame([1, 1], [Sauvegarde::count(), $this->decision()->operations()->where('type', 'validation')->count()]);
    }

    /** L'arrivée des notes de classe ne rend pas dépassés les résultats des compositions déjà calculés. */
    public function test_l_empreinte_d_une_composition_n_a_pas_change(): void
    {
        $examen = $this->examenClos([[$this->ama, '14', '11']]);
        $calcul = $this->calculer($examen);
        $lignes = [];

        foreach ([[$this->maths, '4.00', '14.00'], [$this->francais, '3.00', '11.00']] as [$matiere, $coefficient, $note]) {
            $epreuve = $examen->epreuves()->where('matiere_id', $matiere->id)->sole();
            $lignes[] = [$this->ama->id, $matiere->id, $coefficient, array_values($examen->only([
                'id', 'coefficient', 'base_commune', 'regle_absence_justifiee', 'regle_absence_injustifiee', 'regle_dispense', 'regle_non_evalue', 'regle_rattrapage',
            ])), [[[$epreuve->id, $epreuve->poids, $epreuve->note_maximale, 'present', $note]]]];
        }

        $this->assertSame(hash('sha256', json_encode($lignes, JSON_THROW_ON_ERROR)), $calcul->empreinte);
        $examen->forceFill(['nature' => 'classe'])->save();
        $this->assertTrue(ControleCalcul::perime($calcul));
    }
}
