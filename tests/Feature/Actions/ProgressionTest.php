<?php

namespace Tests\Feature\Actions;

use App\Actions\Configuration\ValiderParametres;
use App\Actions\Deliberations\DemanderReexamen;
use App\Actions\Deliberations\EnregistrerTypeDecision;
use App\Actions\Deliberations\EssayerProgression;
use App\Actions\Deliberations\ModifierDecisionValidee;
use App\Actions\Deliberations\PreparerDeliberation;
use App\Actions\Deliberations\PreparerInscriptions;
use App\Actions\Deliberations\PreparerProgression;
use App\Actions\Deliberations\ProposerDecision;
use App\Actions\Deliberations\ValiderDeliberation;
use App\Actions\Notes\CorrigerNote;
use App\Actions\Resultats\GenererClassement;
use App\Enums\PerimetreClassement;
use App\Enums\StatutDecision;
use App\Enums\StatutInscription;
use App\Models\AnneeScolaire;
use App\Models\Calcul;
use App\Models\ClasseAnnuelle;
use App\Models\Decision;
use App\Models\Deliberation;
use App\Models\Epreuve;
use App\Models\Inscription;
use App\Models\Niveau;
use App\Models\Serie;
use App\Models\TypeDecision;
use App\Models\User;
use App\Models\VersionProgression;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\Cible;
use App\Support\Deliberations\DossierDeliberation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\Concerns\PrepareUneDeliberation;
use Tests\TestCase;

/** F-DEL-001 à 006, F-ELE-004, F-ELE-005, RB-DEL-001 à 008, décision 0013. */
class ProgressionTest extends TestCase
{
    use PrepareUneDeliberation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerProgression();
    }

    /** F-DEL-002 : les seuils viennent de l'école ; les changer change la proposition. */
    public function test_les_propositions_suivent_les_regles_de_l_ecole(): void
    {
        [$esi, $kofi, $afi, $sena] = [$this->inscrire($this->classeA), $this->inscrire($this->classeA), $this->inscrire($this->classeA), $this->inscrire($this->classeA)];
        $this->enVigueur();
        // 13,143 ; 9,429 avec une matière sous 8 ; 5,429 ; aucune note.
        $this->anneeValidee([[$this->ama, '14', '12'], [$esi, '12', '6'], [$kofi, '5', '6'], [$afi, 'dispense', 'dispense'], [$sena, '10', '10']]);
        $this->deliberer();

        $propositions = fn (): array => array_map(fn (Inscription $i): ?int => $this->decision($i)->proposition_id, [$this->ama, $esi, $kofi, $afi, $sena]);
        $this->assertSame([$this->admis->id, $this->conditionnel->id, $this->redoublant->id, null, $this->admis->id], $propositions());
        $this->assertSame(['9.429', '1'], array_column($this->decision($esi)->explication, 'obtenu'));

        $this->enVigueur([$this->regle($this->admis, ['moyenne_annee', 'plus_que', '13,14']), $this->regle($this->redoublant)]);
        $this->deliberer();
        $this->assertSame([$this->admis->id, $this->redoublant->id, $this->redoublant->id, null, $this->redoublant->id], $propositions());
    }

    /** Chaque mesure se lit sur les vrais résultats. */
    public function test_chaque_mesure_peut_servir_dans_une_regle(): void
    {
        $esi = $this->inscrire($this->classeA);
        $ancienne = AnneeScolaire::factory()->create(['intitule' => '2025-2026', 'date_debut' => '2025-09-01', 'date_fin' => '2026-07-01']);
        Inscription::factory()->validee()->create(['eleve_id' => $esi->eleve_id, 'classe_annuelle_id' => ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $ancienne->id, 'niveau_id' => $this->classeA->niveau_id])->id]);
        $this->anneeValidee([[$this->ama, '14', '12'], [$esi, '14', 'absence_injustifiee']]);
        $calcul = Calcul::query()->where('portee', 'annee')->sole();
        $this->fait(GenererClassement::class, $this->annee, PerimetreClassement::Classe, $this->classeA);

        foreach ([
            [['moyenne_periode', 'au_moins', '13', ['numero_periode' => 1]], [true, false]],
            [['moyenne_periode', 'au_moins', '0', ['numero_periode' => 2]], [false, false]],
            [['moyenne_matiere', 'egal', '14', ['matiere_id' => $this->maths->id]], [true, true]],
            [['matieres_sous', 'au_moins', '1', ['seuil' => '12,01']], [true, true]],
            [['matieres_sous', 'au_moins', '1', ['seuil' => '12']], [false, true]],
            [['rang', 'egal', '1'], [true, false]],
            [['absences_injustifiees', 'au_moins', '1'], [false, true]],
            [['niveau_deja_fait', 'au_moins', '1'], [false, true]],
            [['annee_incomplete', 'egal', '1'], [false, false]],
        ] as [$condition, $attendu]) {
            $version = $this->fait(PreparerProgression::class, ['valeur_comparee' => 'affichee', 'regles' => [$this->regle($this->admis, $condition)], 'parcours' => []]);
            $essai = $this->fait(EssayerProgression::class, $version, $calcul);
            $this->assertSame($attendu, $essai->map(fn (array $l): bool => $l['regle'] !== null)->all(), $condition[0]);
        }

        $this->assertSame([0, 0], [Deliberation::count(), Decision::count()]);
    }

    /** 9,714 s'affiche 10 sans décimale : l'école choisit la valeur comparée. */
    public function test_l_ecole_choisit_la_moyenne_comparee(): void
    {
        $this->reglages(['nombre_decimales' => 0]);
        $this->anneeValidee([[$this->ama, '9.5', '10']]);
        $calcul = Calcul::query()->where('portee', 'annee')->sole();

        foreach (['affichee' => true, 'exacte' => false] as $valeur => $attendu) {
            $version = $this->fait(PreparerProgression::class, ['valeur_comparee' => $valeur, 'regles' => $this->reglesExemple(), 'parcours' => []]);
            $this->assertSame($attendu, $this->fait(EssayerProgression::class, $version, $calcul)->sole()['regle']->type_decision_id === $this->admis->id);
        }
    }

    public function test_une_regle_de_rang_attend_le_classement(): void
    {
        $this->enVigueur([$this->regle($this->admis, ['rang', 'au_plus', '3'])]);
        $this->anneeValidee([[$this->ama, '14', '12']]);
        $this->erreurSur('classement', fn () => $this->deliberer());
        $this->fait(GenererClassement::class, $this->annee, PerimetreClassement::Classe, $this->classeA);
        $this->deliberer();
        $this->assertSame($this->admis->id, $this->decision()->proposition_id);
    }

    /** La règle la plus précise s'applique seule : niveau et série, puis niveau, puis école. */
    public function test_une_regle_du_niveau_remplace_celles_de_l_ecole(): void
    {
        $serie = Serie::factory()->create();
        $this->cinquieme->series()->attach($serie);
        $version = $this->enVigueur([
            $this->regle($this->admis),
            ['niveau_id' => $this->cinquieme->id, ...$this->regle($this->conditionnel)],
            ['niveau_id' => $this->cinquieme->id, 'serie_id' => $serie->id, ...$this->regle($this->redoublant)],
        ]);
        $proposee = fn (?int $niveau, ?int $serie): array => $version->reglesPour(new ClasseAnnuelle(['niveau_id' => $niveau, 'serie_id' => $serie]))->pluck('type_decision_id')->all();

        $this->assertSame([$this->admis->id], $proposee($this->classeA->niveau_id, null));
        $this->assertSame([$this->conditionnel->id], $proposee($this->cinquieme->id, null));
        $this->assertSame([$this->conditionnel->id], $proposee($this->cinquieme->id, $serie->id + 1));
        $this->assertSame([$this->redoublant->id], $proposee($this->cinquieme->id, $serie->id));
    }

    public function test_une_configuration_incoherente_est_refusee(): void
    {
        $serie = Serie::factory()->create();
        $sixieme = $this->classeA->niveau_id;
        $preparer = fn (array $regles, array $parcours = []) => fn () => $this->fait(PreparerProgression::class, ['valeur_comparee' => 'affichee', 'regles' => $regles, 'parcours' => $parcours]);

        $this->erreurSur('regles.0.conditions.0.seuil', $preparer([$this->regle($this->admis, ['matieres_sous', 'au_plus', '1'])]));
        $this->erreurSur('regles.0.conditions.0.matiere_id', $preparer([$this->regle($this->admis, ['moyenne_matiere', 'au_moins', '10'])]));
        $this->erreurSur('regles.0.conditions.0.valeur', $preparer([$this->regle($this->admis, ['moyenne_annee', 'au_moins', 'dix'])]));
        $this->erreurSur('regles.0.conditions.0.valeur', $preparer([$this->regle($this->admis, ['annee_incomplete', 'au_moins', '3'])]));
        $this->erreurSur('regles.0.serie_id', $preparer([['serie_id' => $serie->id, ...$this->regle($this->admis)]]));
        $this->erreurSur('parcours.0.serie_suivante_id', $preparer([], [['niveau_id' => $sixieme, 'niveau_suivant_id' => $this->cinquieme->id, 'serie_suivante_id' => $serie->id]]));
        $this->erreurSur('parcours.1.niveau_suivant_id', $preparer([], [['niveau_id' => $sixieme], ['niveau_id' => $sixieme, 'niveau_suivant_id' => $this->cinquieme->id]]));
        $this->assertSame(0, VersionProgression::count());
    }

    /** RB-CFG-002 : une version validée et une décision utilisée ne se réécrivent pas. */
    public function test_une_configuration_validee_est_figee(): void
    {
        $version = $this->enVigueur();
        $this->assertThrows(fn () => $version->regles()->first()->update(['ordre' => 9]), LogicException::class);
        $this->assertThrows(fn () => $version->regles()->first()->conditions()->first()->update(['valeur' => '5']), LogicException::class);
        $this->assertThrows(fn () => $version->parcours()->first()->update(['niveau_suivant_id' => null]), LogicException::class);
        $this->erreurSur('libelle', fn () => $this->fait(EnregistrerTypeDecision::class, ['libelle' => 'Admise', 'effet' => 'niveau_suivant'], $this->admis));
        $this->erreurSur('active', fn () => $this->fait(EnregistrerTypeDecision::class, ['libelle' => 'Admis', 'effet' => 'niveau_suivant', 'active' => false], $this->admis));

        $suivante = $this->fait(PreparerProgression::class, ['valeur_comparee' => 'affichee', 'regles' => [$this->regle($this->type('Félicité', 'niveau_suivant'))], 'parcours' => []]);
        $this->fait(EnregistrerTypeDecision::class, ['libelle' => 'Félicité', 'effet' => 'niveau_suivant', 'active' => false], TypeDecision::query()->where('libelle', 'Félicité')->sole());
        $this->erreurSur('regles', fn () => $this->fait(ValiderParametres::class, $suivante));
        $this->assertTrue(VersionProgression::courante()->is($version));
    }

    /** F-DEL-003 : sans règle, le proviseur décide seul. RB-DEL-001 : jamais sans résultats validés. */
    public function test_le_proviseur_decide_sans_proposition(): void
    {
        $this->erreurSur('calcul', fn () => $this->deliberer());
        $this->anneeValidee([[$this->ama, '14', '12']]);
        $this->erreurSur('progression', fn () => $this->deliberer());
        $this->enVigueur([]);
        $deliberation = $this->deliberer();
        $id = $this->decision()->id;

        $this->erreurSur("decisions.{$id}.decision", fn () => $this->fait(ValiderDeliberation::class, $deliberation));
        $this->fait(ValiderDeliberation::class, $deliberation, [$id => ['type_decision_id' => $this->admis->id]]);
        $this->assertSame([$this->cinquieme->id, null], [$this->decision()->niveau_vise_id, $this->decision()->proposition_id]);
        $this->erreurSur('decisions', fn () => $this->fait(ValiderDeliberation::class, $deliberation));
    }

    /** P4 : plusieurs suites, orientation, fin de scolarité, parcours oublié. */
    public function test_le_niveau_suivant_vient_du_parcours_de_l_ecole(): void
    {
        [$c, $d] = [Serie::factory()->create(), Serie::factory()->create()];
        $this->cinquieme->series()->attach([$c->id, $d->id]);
        $sixieme = $this->classeA->niveau_id;
        $suite = fn (Serie $s): array => ['niveau_id' => $sixieme, 'niveau_suivant_id' => $this->cinquieme->id, 'serie_suivante_id' => $s->id];
        $esi = $this->inscrire($this->classeA);
        $this->enVigueur(null, [$suite($c), $suite($d)]);
        $this->anneeValidee([[$this->ama, '14', '12'], [$esi, '14', '12']]);
        $deliberation = $this->deliberer();
        $id = $this->decision()->id;
        $valider = function (array $choix) use (&$id, $deliberation): void {
            $this->fait(ValiderDeliberation::class, $deliberation, [$id => $choix], [$id]);
        };

        $this->erreurSur("decisions.{$id}.niveau_vise_id", fn () => $valider([]));
        $this->erreurSur("decisions.{$id}.niveau_vise_id", fn () => $valider(['niveau_vise_id' => $sixieme]));
        $valider(['niveau_vise_id' => $this->cinquieme->id, 'serie_visee_id' => $d->id]);
        $this->assertSame([$this->cinquieme->id, $d->id], [$this->decision()->niveau_vise_id, $this->decision()->serie_visee_id]);
        $this->assertSame(StatutDecision::Proposee, $this->decision($esi)->statut);

        $orientation = $this->type('Orientation', 'orientation', ['justification_obligatoire' => true]);
        $id = $this->decision($esi)->id;
        $autre = Niveau::factory()->create();
        $this->erreurSur("decisions.{$id}.serie_visee_id", fn () => $valider(['type_decision_id' => $orientation->id, 'motif' => 'Projet', 'niveau_vise_id' => $autre->id, 'serie_visee_id' => $c->id]));
        $valider(['type_decision_id' => $orientation->id, 'motif' => 'Projet', 'niveau_vise_id' => $autre->id]);
        $this->assertSame($autre->id, $this->decision($esi)->niveau_vise_id);
    }

    public function test_une_fin_de_scolarite_ou_un_depart_ne_prepare_pas_d_inscription(): void
    {
        $this->enVigueur(null, []);
        AnneeScolaire::factory()->create(['intitule' => '2027-2028', 'date_debut' => '2027-09-06', 'date_fin' => '2028-07-07']);
        $esi = $this->inscrire($this->classeA);
        $this->anneeValidee([[$this->ama, '14', '12'], [$esi, '14', '12']]);
        $deliberation = $this->deliberer();
        $this->erreurSur("decisions.{$this->decision()->id}.parcours", fn () => $this->fait(ValiderDeliberation::class, $deliberation));

        $this->enVigueur(null, [['niveau_id' => $this->classeA->niveau_id]]);
        $deliberation = $this->deliberer();
        $this->fait(ValiderDeliberation::class, $deliberation, [$this->decision($esi)->id => ['type_decision_id' => $this->type('Départ', 'depart')->id, 'motif' => 'Déménagement']]);
        $this->assertSame([StatutDecision::Validee, StatutDecision::Validee], [$this->decision()->statut, $this->decision($esi)->statut]);
        $this->assertCount(0, $this->fait(PreparerInscriptions::class, $deliberation));
    }

    /** Tout ou rien, et un réexamen demande un choix. */
    public function test_un_reexamen_bloque_la_validation_de_la_classe(): void
    {
        $esi = $this->inscrire($this->classeA);
        $this->enVigueur();
        $this->anneeValidee([[$this->ama, '14', '12'], [$esi, '5', '6']]);
        $deliberation = $this->deliberer();
        $this->erreurSur('motif', fn () => $this->fait(DemanderReexamen::class, $this->decision($esi), ' '));
        $this->fait(DemanderReexamen::class, $this->decision($esi), 'Revoir avec la famille');

        $this->erreurSur("decisions.{$this->decision($esi)->id}.decision", fn () => $this->fait(ValiderDeliberation::class, $deliberation));
        $this->assertSame(StatutDecision::Proposee, $this->decision()->statut);
        $this->fait(ProposerDecision::class, $this->decision($esi), $this->conditionnel, ['motif' => 'Progrès au dernier trimestre']);
        $this->fait(ValiderDeliberation::class, $deliberation);
        $this->assertSame([$this->conditionnel->id, 'Progrès au dernier trimestre'], [$this->decision($esi)->choix_id, $this->decision($esi)->motif]);
    }

    /** RB-CFG-002, RB-DEL-001 : une note corrigée oblige à refaire, sans toucher une décision validée. */
    public function test_de_nouveaux_resultats_ne_changent_pas_une_decision_validee(): void
    {
        $esi = $this->inscrire($this->classeA);
        $this->enVigueur();
        $this->anneeValidee([[$this->ama, '14', '12'], [$esi, '14', '12']]);
        $deliberation = $this->deliberer();
        $this->fait(ValiderDeliberation::class, $deliberation, [], [$this->decision()->id]);

        foreach ([$this->ama, $esi] as $eleve) {
            $this->fait(CorrigerNote::class, $this->presence(Epreuve::query()->where('matiere_id', $this->maths->id)->sole(), $eleve), '2', 'Copie échangée');
        }

        $this->officialiser($this->periode, null, 'Correction');
        $this->erreurSur('calcul', fn () => $this->fait(ValiderDeliberation::class, $deliberation));
        $this->erreurSur('calcul', fn () => $this->deliberer());
        $this->officialiser($this->annee, null, 'Correction');
        $deliberation = $this->deliberer();

        $this->assertSame([$this->admis->id, StatutDecision::Validee], [$this->decision()->choix_id, $this->decision()->statut]);
        $this->assertSame($this->redoublant->id, $this->decision($esi)->proposition_id);
        $dossier = DossierDeliberation::lire($this->proviseur, $deliberation)->keyBy('decision.inscription_id');
        $this->assertSame([true, false], [$dossier[$this->ama->id]['resultats_refaits'], $dossier[$esi->id]['resultats_refaits']]);
        $this->assertSame(['Maths' => '2.0000', 'Français' => '12.0000'], $dossier[$esi->id]['matieres']);
    }

    /** P3 : possible avec un motif tant que la nouvelle inscription n'est pas validée. */
    public function test_une_decision_validee_change_avant_la_nouvelle_inscription(): void
    {
        $this->enVigueur();
        AnneeScolaire::factory()->create(['intitule' => '2027-2028', 'date_debut' => '2027-09-06', 'date_fin' => '2028-07-07']);
        $this->anneeValidee([[$this->ama, '14', '12']]);
        $deliberation = $this->deliberer();
        $changer = fn (TypeDecision $type, string $motif) => $this->fait(ModifierDecisionValidee::class, $this->decision(), $type, ['motif' => $motif]);
        $this->erreurSur('decision', fn () => $changer($this->redoublant, 'Famille'));
        $this->fait(ValiderDeliberation::class, $deliberation);
        $premiere = $this->fait(PreparerInscriptions::class, $deliberation)->sole();
        $this->erreurSur('decision', fn () => $this->fait(ProposerDecision::class, $this->decision(), $this->redoublant, ['motif' => 'Famille']));

        $this->erreurSur('motif', fn () => $changer($this->redoublant, ''));
        $changer($this->redoublant, 'Demande de la famille');
        $this->assertSame(StatutInscription::Annulee, $premiere->fresh()->statut);
        $seconde = $this->fait(PreparerInscriptions::class, $deliberation)->sole();
        $this->assertSame('redoublement', $seconde->type->value);

        $seconde->update(['statut' => StatutInscription::Validee]);
        $this->erreurSur('inscription', fn () => $changer($this->admis, 'Finalement'));
    }

    /** MP-001 : préparer et proposer se délèguent, valider non. SEC-003 : chacun dans son périmètre. */
    public function test_les_deliberations_respectent_les_droits(): void
    {
        $this->enVigueur();
        $this->anneeValidee([[$this->ama, '14', '12']]);
        $delegueA = $this->delegue(Cible::sur($this->classeA), 'deliberations.preparer', 'deliberations.proposer', 'deliberations.consulter');
        $delegueB = $this->delegue(Cible::sur($this->classeB), 'deliberations.preparer', 'deliberations.proposer', 'deliberations.consulter');

        $this->interdit($delegueB, PreparerDeliberation::class, $this->classeA);
        $deliberation = app(PreparerDeliberation::class)->executer($delegueA, $this->classeA);
        app(ProposerDecision::class)->executer($delegueA, $this->decision(), $this->redoublant, ['motif' => 'Avis']);
        $this->interdit($delegueB, ProposerDecision::class, $this->decision(), $this->redoublant, ['motif' => 'Avis']);
        $this->interdit($delegueA, ValiderDeliberation::class, $deliberation);
        $this->interdit($delegueA, DemanderReexamen::class, $this->decision(), 'Avis');
        $this->interdit($delegueA, ModifierDecisionValidee::class, $this->decision(), $this->admis, ['motif' => 'Avis']);
        $this->interdit($delegueA, EnregistrerTypeDecision::class, ['libelle' => 'X', 'effet' => 'attente']);
        $this->interdit($delegueA, PreparerProgression::class, ['valeur_comparee' => 'affichee', 'regles' => [], 'parcours' => []]);
        $this->assertSame([1, 0], [DossierDeliberation::lire($delegueA, $deliberation)->count(), DossierDeliberation::lire($delegueB, $deliberation)->count()]);

        // Rien pour l'élève avant la publication (lot 9).
        $eleve = User::factory()->create()->assignRole('eleve');
        $this->ama->eleve->update(['user_id' => $eleve->id]);
        $this->assertFalse(Autorisation::peut($eleve->fresh(), 'deliberations.consulter_sa_decision', $this->decision()));
    }
}
