<?php

namespace Tests\Unit\Calcul;

use App\Calcul\Candidat;
use App\Calcul\Classement;
use App\Calcul\Evaluation;
use App\Calcul\ExamenEvalue;
use App\Calcul\MatiereEvaluee;
use App\Calcul\Moyenne;
use App\Calcul\NoteRetenue;
use App\Calcul\ReglesNotes;
use App\Calcul\ResultatEleve;
use App\Calcul\Tentative;
use App\Enums\MethodeGenerale;
use App\Enums\MethodeMoyenne;
use App\Enums\ModePresentation;
use App\Enums\NatureExamen;
use App\Enums\NumerotationRang;
use App\Enums\RegleRattrapage;
use App\Enums\RegleStatut;
use App\Enums\Sens;
use App\Enums\StatutNote;
use Brick\Math\BigRational;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Jeu de cas de référence du moteur, calculés à la main (PD-001 lot 6). Les mêmes sont expliqués dans docs/decisions/0012-calcul-des-resultats.md
 * pour être validés par l'établissement. Règles : absence injustifiée et non évalué comptent zéro.
 */
class CasDeReferenceTest extends TestCase
{
    /** F-CAL-001, RB-NOT-003 : 35/40 = 17,50/20. */
    public function test_une_note_se_convertit_sur_la_base_commune(): void
    {
        $this->assertSame('17.50', $this->officielle($this->retenue($this->note('35', '40'))->note, 2));
        $this->assertSame('35/3', (string) $this->retenue($this->note('17.5', '30'))->note);
    }

    /** F-CAL-005, RB-CAL-008 à 011. */
    #[DataProvider('presentations')]
    public function test_la_valeur_officielle_suit_le_reglage(string $exacte, ModePresentation $mode, int $decimales, string $attendue): void
    {
        $this->assertSame($attendue, Moyenne::officielle(BigRational::of($exacte), $mode, $decimales));
    }

    /** @return list<array{string, ModePresentation, int, string}> */
    public static function presentations(): array
    {
        [$arrondi, $troncature] = ModePresentation::cases();

        return [
            ['14.678', $arrondi, 2, '14.68'], ['14.678', $troncature, 2, '14.67'],
            // 89/7 = 12,714285…
            ['89/7', $arrondi, 3, '12.714'], ['89/7', $arrondi, 4, '12.7143'], ['89/7', $troncature, 4, '12.7142'], ['89/7', $arrondi, 0, '13'],
            ['12.5', $arrondi, 0, '13'], ['9.9996', $arrondi, 3, '10.000'], ['9.9996', $troncature, 3, '9.999'],
        ];
    }

    /** RB-CAL-005 : (14 × 4 + 11 × 3) ÷ 7. */
    public function test_la_moyenne_generale_applique_les_coefficients_des_matieres(): void
    {
        $resultat = $this->calculer(['maths' => ['4', [['1', [$this->note('14')]]]], 'francais' => ['3', [['1', [$this->note('11')]]]]]);

        $this->assertSame('89/7', (string) $resultat->moyenne);
        $this->assertSame('14', (string) $resultat->matieres['maths']->moyenne);
    }

    /** REC-015, RB-CAL-004 à 006 : Maths 10 et 16 (coef. 4), Français 11 (coef. 3). Les deux méthodes donnent des résultats différents. */
    public function test_la_moyenne_generale_suit_la_methode_configuree(): void
    {
        $matieres = ['maths' => ['4', [['1', [$this->note('10')]], ['1', [$this->note('16')]]]], 'francais' => ['3', [['1', [$this->note('11')]]]]];

        // Par matière : (13 × 4 + 11 × 3) ÷ 7.
        $this->assertSame('85/7', (string) $this->calculer($matieres)->moyenne);
        // Directe : (10 × 4 + 16 × 4 + 11 × 3) ÷ 11.
        $this->assertSame('137/11', (string) $this->calculer($matieres, generale: MethodeGenerale::PonderationDirecte)->moyenne);
    }

    /** RB-CAL-002, RB-CAL-003 : rédaction 12/20 (poids 2), oral 8/10 (poids 1), puis un devoir à 10 : la composition ne compte qu'une fois. */
    public function test_les_epreuves_d_un_examen_font_une_seule_note(): void
    {
        $matieres = ['francais' => ['3', [['1', [[$this->note('12'), '2'], [$this->note('8', '10'), '1']]], ['1', [$this->note('10')]]]]];

        // ((12 × 2 + 16) ÷ 3 + 10) ÷ 2
        $this->assertSame('35/3', (string) $this->calculer($matieres)->moyenne);
        // ((12 + 16) ÷ 2 + 10) ÷ 2
        $this->assertSame('12', (string) $this->calculer($matieres, MethodeMoyenne::Simple)->moyenne);
    }

    public function test_un_examen_peut_compter_double(): void
    {
        $this->assertSame('14', (string) $this->calculer(['maths' => ['4', [['1', [$this->note('10')]], ['2', [$this->note('16')]]]]])->moyenne);
    }

    /** F-CAL-004, RB-CAL-007 : zéro garde son coefficient ; une épreuve exclue le perd. */
    #[DataProvider('statuts')]
    public function test_un_statut_suit_sa_regle(StatutNote $statut, string $attendue): void
    {
        $resultat = $this->calculer(['maths' => ['4', [['1', [new Tentative($statut)]]]], 'francais' => ['3', [['1', [$this->note('14')]]]]]);

        $this->assertSame($attendue, (string) $resultat->moyenne);
    }

    /** @return array<string, array{StatutNote, string}> */
    public static function statuts(): array
    {
        return [
            'absence injustifiée : (0 × 4 + 14 × 3) ÷ 7' => [StatutNote::AbsenceInjustifiee, '6'],
            'non évalué : zéro' => [StatutNote::NonEvalue, '6'],
            'absence justifiée : exclue' => [StatutNote::AbsenceJustifiee, '14'],
            'dispense : exclue' => [StatutNote::Dispense, '14'],
        ];
    }

    /** RB-NOT-004, RB-NOT-013 : jamais de moyenne avec une donnée qui manque. */
    public function test_une_donnee_manquante_bloque_la_moyenne(): void
    {
        foreach ([new Tentative(StatutNote::Present), new Tentative(null), new Tentative(StatutNote::RattrapagePrevu)] as $tentative) {
            $resultat = $this->calculer(['maths' => ['4', [['1', [$tentative]]]], 'francais' => ['3', [['1', [$this->note('14')]]]]]);

            $this->assertSame([null, null, '14'], [$resultat->moyenne, $resultat->matieres['maths']->moyenne, (string) $resultat->matieres['francais']->moyenne]);
            $this->assertCount(1, $resultat->blocages());
        }

        $bloquant = new ReglesNotes('20', RegleStatut::Bloquer, RegleStatut::Bloquer, RegleStatut::Bloquer, RegleStatut::Bloquer);
        $this->assertNotNull(NoteRetenue::pour(new Evaluation(new Tentative(StatutNote::Dispense)), $bloquant)->blocage);
    }

    public function test_sans_note_a_compter_il_n_y_a_pas_de_moyenne(): void
    {
        $resultat = $this->calculer(['maths' => ['4', [['1', [new Tentative(StatutNote::Dispense)]]]]]);

        $this->assertSame([null, []], [$resultat->moyenne, $resultat->blocages()]);
        $this->assertNull($this->calculer([])->moyenne);
    }

    /** REC-016, F-EXA-005 : la note retenue change, les tentatives restent. */
    #[DataProvider('rattrapages')]
    public function test_un_rattrapage_suit_la_regle_de_l_examen(Tentative $initiale, Tentative $rattrapage, ?string $meilleure, ?string $derniere, ?string $remplacement): void
    {
        $retenue = fn (RegleRattrapage $r): ?string => NoteRetenue::pour(new Evaluation($initiale, '1', [$rattrapage]), $this->regles($r))->note?->toString();

        $this->assertSame([$meilleure, $derniere, $remplacement],
            [$retenue(RegleRattrapage::MeilleureNote), $retenue(RegleRattrapage::DerniereNote), $retenue(RegleRattrapage::Remplacement)]);
    }

    /** @return array<string, array{Tentative, Tentative, ?string, ?string, ?string}> meilleure, dernière, remplacement */
    public static function rattrapages(): array
    {
        $note = fn (string $v): Tentative => new Tentative(StatutNote::Present, $v);
        [$injustifiee, $justifiee] = [new Tentative(StatutNote::AbsenceInjustifiee), new Tentative(StatutNote::AbsenceJustifiee)];

        return [
            '8 puis 12' => [$note('8'), $note('12'), '12', '12', '12'],
            '12 puis 8' => [$note('12'), $note('8'), '12', '8', '8'],
            '8 puis absent' => [$note('8'), $injustifiee, '8', '8', '0'],
            'absent puis 11,5' => [$justifiee, $note('11.5'), '23/2', '23/2', '23/2'],
            'absent deux fois' => [$justifiee, $injustifiee, '0', '0', '0'],
            'rattrapage pas encore passé' => [$note('8'), new Tentative(null), null, null, null],
        ];
    }

    public function test_un_rattrapage_sans_regle_est_refuse(): void
    {
        $this->expectException(InvalidArgumentException::class);
        NoteRetenue::pour(new Evaluation($this->note('8'), '1', [$this->note('12')]), $this->regles());
    }

    /** F-CAL-008 : trois trimestres, avec les valeurs exactes et non les valeurs affichées. */
    public function test_une_annee_reunit_les_trimestres(): void
    {
        $trimestres = [BigRational::of('89/7'), BigRational::of('85/7'), BigRational::of('12')];

        $this->assertSame('86/7', (string) Moyenne::ponderee(array_map(fn (BigRational $m): array => [$m, '1'], $trimestres)));
        $this->assertSame('171/14', (string) Moyenne::ponderee([[$trimestres[0], '1'], [$trimestres[1], '1'], [$trimestres[2], '2']]));
    }

    public function test_un_coefficient_nul_est_refuse(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Moyenne::ponderee([[BigRational::of('12'), '0']]);
    }

    /** REC-017, F-CAL-007, RB-CAL-015 : deux premiers ex æquo, puis 3e (standard) ou 2e (dense). */
    public function test_deux_eleves_a_egalite_ont_le_meme_rang(): void
    {
        $eleves = [new Candidat('yao', '12.714'), new Candidat('ama', '15.200'), new Candidat('kofi', null), new Candidat('esi', '15.2'), new Candidat('afi', '9.5')];

        $this->assertSame(['yao' => 3, 'ama' => 1, 'kofi' => null, 'esi' => 1, 'afi' => 4], Classement::ranger($eleves, NumerotationRang::Standard));
        $this->assertSame(['yao' => 2, 'ama' => 1, 'kofi' => null, 'esi' => 1, 'afi' => 3], Classement::ranger($eleves, NumerotationRang::Dense));
    }

    /** RB-CAL-014 : un critère configuré départage avant de donner le même rang. */
    public function test_un_critere_departage_les_egalites(): void
    {
        $eleves = [new Candidat(1, '15', ['9']), new Candidat(2, '15', ['12']), new Candidat(3, '15', [null]), new Candidat(4, '15', ['12'])];

        $this->assertSame([1 => 3, 2 => 1, 3 => 4, 4 => 1], Classement::ranger($eleves, NumerotationRang::Standard, [Sens::Decroissant]));
        $this->assertSame([1 => 1, 2 => 2, 3 => 4, 4 => 2], Classement::ranger($eleves, NumerotationRang::Standard, [Sens::Croissant]));
    }

    private function note(string $valeur, string $sur = '20'): Tentative
    {
        return new Tentative(StatutNote::Present, $valeur, $sur);
    }

    private function regles(?RegleRattrapage $rattrapage = null): ReglesNotes
    {
        return new ReglesNotes('20', RegleStatut::ExclureDuCalcul, RegleStatut::CompterZero, RegleStatut::ExclureDuCalcul, RegleStatut::CompterZero, $rattrapage);
    }

    private function retenue(Tentative $tentative): NoteRetenue
    {
        return NoteRetenue::pour(new Evaluation($tentative), $this->regles());
    }

    private function officielle(BigRational $exacte, int $decimales): string
    {
        return Moyenne::officielle($exacte, ModePresentation::Arrondi, $decimales);
    }

    /** @param  array<string, array{string, list<array{string, list<Tentative|array{Tentative, string}>}>}>  $matieres  coefficient, puis examens [coefficient, épreuves] */
    private function calculer(array $matieres, MethodeMoyenne $matiere = MethodeMoyenne::Ponderee, MethodeGenerale $generale = MethodeGenerale::ParMatiere): ResultatEleve
    {
        return ResultatEleve::calculer(array_map(fn (array $m): MatiereEvaluee => new MatiereEvaluee($m[0], array_map(
            fn (array $e): ExamenEvalue => new ExamenEvalue($this->regles(), array_map(
                fn (Tentative|array $t): Evaluation => is_array($t) ? new Evaluation($t[0], $t[1]) : new Evaluation($t), $e[1]), $e[0]), $m[1])), $matieres), $matiere, $generale);
    }

    /** Décision 0017 : un vrai bulletin 2020-2021 de l'école. Moyenne de classe et composition comptent autant ; l'Ewé, coefficient 0, ne compte pas. */
    public function test_le_calcul_retrouve_un_vrai_bulletin_de_l_ecole(): void
    {
        $regles = new ReglesNotes('20', RegleStatut::ExclureDuCalcul, RegleStatut::CompterZero, RegleStatut::ExclureDuCalcul, RegleStatut::CompterZero);
        // Notes de classe, composition, coefficient, moyenne imprimée.
        $bulletin = [
            'pct' => [['20', '20'], '18', '2', '19.00'], 'svt' => [['16.5', '19'], '17', '2', '17.38'], 'maths' => [['18', '15'], '15.5', '2', '16.00'],
            'francais' => [['13', '15'], '20', '3', '17.00'], 'anglais' => [['17.5', '17.5'], '17', '2', '17.25'], 'ecm' => [['18', '20'], '19.5', '2', '19.25'],
            'histoire' => [['18.5', '19'], '17.5', '2', '18.13'], 'musique' => [['20'], '20', '1', '20.00'], 'menager' => [['14'], '16', '1', '15.00'],
            'ewe' => [[], '19', '0', '19.00'], 'eps' => [['15'], '16', '1', '15.50'],
        ];
        $matieres = array_map(fn (array $m): MatiereEvaluee => new MatiereEvaluee($m[2], [
            ...array_map(fn (string $n): ExamenEvalue => new ExamenEvalue($regles, [new Evaluation($this->note($n))], nature: NatureExamen::Classe), $m[0]),
            new ExamenEvalue($regles, [new Evaluation($this->note($m[1]))]),
        ]), $bulletin);
        $resultat = ResultatEleve::calculer($matieres, MethodeMoyenne::Ponderee, MethodeGenerale::ParMatiere, ['classe' => '1', 'composition' => '1']);

        $this->assertSame(array_map(fn (array $m): string => $m[3], $bulletin), array_map(fn ($m): string => $this->officielle($m->moyenne, 2), $resultat->matieres));
        $this->assertSame('17.53', $this->officielle($resultat->moyenne, 2));
    }
}
