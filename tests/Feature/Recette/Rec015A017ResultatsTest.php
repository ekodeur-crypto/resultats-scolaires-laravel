<?php

namespace Tests\Feature\Recette;

use App\Actions\Examens\OrganiserRattrapage;
use App\Actions\Resultats\GenererClassement;
use App\Enums\PerimetreClassement;
use App\Models\Classement;
use App\Models\NoteRetenue;
use App\Models\Rang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CalculeDesResultats;
use Tests\TestCase;

class Rec015A017ResultatsTest extends TestCase
{
    use CalculeDesResultats, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerCalculs();
    }

    /** REC-015, F-CAL-002, F-CAL-003, F-CAL-005 : Maths 10 et 16 (coef. 4), Français 11 deux fois (coef. 3). */
    #[DataProvider('methodes')]
    public function test_rec_015_une_moyenne_suit_la_methode_configuree(string $matiere, string $presentation, string $exacte, string $officielle): void
    {
        $this->examenClos([[$this->ama, '10', '11']]);
        $this->examenClos([[$this->ama, '16', '11']], ['coefficient' => '2']);
        $this->reglages(['methode_moyenne_matiere' => $matiere, 'mode_presentation' => $presentation]);

        $resultat = $this->resultat($this->calculer($this->periode));
        $this->assertSame([$exacte, $officielle], [$resultat->moyenne_exacte, $resultat->moyenne_officielle]);
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function methodes(): array
    {
        return [
            // Maths (10 + 16 × 2) ÷ 3 = 14 ; (14 × 4 + 11 × 3) ÷ 7.
            'pondérée, arrondie' => ['ponderee', 'arrondi', '89/7', '12.7140'],
            // Maths (10 + 16) ÷ 2 = 13 ; (13 × 4 + 11 × 3) ÷ 7 = 12,142857…
            'simple, arrondie' => ['simple', 'arrondi', '85/7', '12.1430'],
            'simple, tronquée' => ['simple', 'troncature', '85/7', '12.1420'],
        ];
    }

    /** REC-016, F-EXA-005 : la règle choisit, les deux tentatives restent visibles. */
    #[DataProvider('regles')]
    public function test_rec_016_un_rattrapage_garde_ses_tentatives(string $regle, string $attendue): void
    {
        [$examen, $maths, $francais] = $this->ouvert(['classes' => [$this->classeA->id], 'regle_rattrapage' => $regle]);
        $this->noter($maths, $this->ama, '12');
        $this->relever($francais, $this->ama, 'dispense');
        $rattrapage = $this->fait(OrganiserRattrapage::class, $maths, ['participations' => [$this->participation($examen, $this->ama)], 'date' => '2026-12-10']);
        $this->noter($rattrapage, $this->ama, '8');
        $this->clore($examen);

        $this->assertSame($attendue, $this->resultat($this->calculer($examen))->moyenne_exacte);
        $lignes = NoteRetenue::query()->whereIn('epreuve_id', [$maths->id, $rattrapage->id])->orderBy('epreuve_id')->get();
        $this->assertSame(['12.00', '8.00'], $lignes->pluck('valeur')->all());
        $this->assertSame([$attendue === '12', $attendue === '8'], $lignes->pluck('retenue')->all());
    }

    /** @return array<string, array{string, string}> */
    public static function regles(): array
    {
        return ['meilleure' => ['meilleure_note', '12'], 'dernière' => ['derniere_note', '8'], 'remplacement' => ['remplacement', '8']];
    }

    /** REC-017, F-CAL-006, F-CAL-007, RB-CAL-015. */
    public function test_rec_017_un_classement_donne_le_meme_rang_aux_ex_aequo(): void
    {
        [$esi, $kofi, $afi] = [$this->inscrire($this->classeA), $this->inscrire($this->classeA), $this->inscrire($this->classeA)];
        $examen = $this->examenClos([[$this->ama, '15', '15'], [$esi, '15', '15'], [$kofi, '12', '16'], [$afi, 'dispense', 'dispense']]);
        $this->officialiser($examen);

        $general = $this->fait(GenererClassement::class, $examen, PerimetreClassement::Classe, $this->classeA);
        $this->assertEquals([$this->ama->id => 1, $esi->id => 1, $kofi->id => 3, $afi->id => null], $this->rangs($general));
        $this->assertSame(3, $general->effectif);

        $francais = $this->fait(GenererClassement::class, $examen, PerimetreClassement::Classe, $this->classeA, $this->francais);
        $this->assertEquals([$this->ama->id => 2, $esi->id => 2, $kofi->id => 1, $afi->id => null], $this->rangs($francais));
    }

    public function test_rec_017_un_niveau_attend_toutes_ses_classes(): void
    {
        [$examen, $maths, $francais] = $this->ouvert();

        foreach ([[$this->ama, '12'], [$this->yao, '14']] as [$eleve, $note]) {
            $this->noter($maths, $eleve, $note);
            $this->noter($francais, $eleve, $note);
        }

        $this->clore($examen);
        $this->officialiser($examen);
        $classer = fn () => $this->fait(GenererClassement::class, $examen, PerimetreClassement::Niveau, $this->classeA);
        $this->erreurSur('calcul', $classer);
        $this->officialiser($examen, $this->classeB);
        $this->assertEquals([$this->ama->id => 2, $this->yao->id => 1], $this->rangs($classer()));

        $this->erreurSur('perimetre', fn () => $this->fait(GenererClassement::class, $examen, PerimetreClassement::Serie, $this->classeA));
        $this->assertSame(2, $classer()->version);
        $this->assertSame(2, Classement::count());
    }

    /** @return array<int, ?int> */
    private function rangs(Classement $classement): array
    {
        return $classement->rangs()->with('resultat')->get()->mapWithKeys(fn (Rang $r): array => [$r->resultat->inscription_id => $r->rang])->all();
    }
}
