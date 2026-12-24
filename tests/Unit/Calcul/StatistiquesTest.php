<?php

namespace Tests\Unit\Calcul;

use App\Calcul\Statistiques;
use App\Enums\ModePresentation;
use PHPUnit\Framework\TestCase;

/** F-STA-002, RB-STA-001, décision 0016 (V6). */
class StatistiquesTest extends TestCase
{
    /** @return array<string, mixed> */
    private function resumer(array $valeurs, ?string $seuil = '10', string $base = '20'): array
    {
        $lignes = array_map(fn (string $v): array => ['exacte' => $v, 'officielle' => $v, 'base' => '20'], $valeurs);

        return Statistiques::resumer($lignes, $base, $seuil, $base === '20' ? ['0', '5', '10', '15', '20'] : ['0', '50', '100'], ModePresentation::Arrondi, 2);
    }

    public function test_moyenne_taux_et_tranches(): void
    {
        $r = $this->resumer(['0', '5', '9.99', '10', '15', '20']);

        $this->assertSame([6, '10.00', 3, '50.0'], [$r['effectif'], $r['moyenne'], $r['reussites'], $r['taux']]);
        // Une borne appartient à la tranche du dessus, 20 à la dernière.
        $this->assertSame([1, 2, 1, 2], array_column($r['repartition'], 'effectif'));
    }

    public function test_la_moyenne_part_des_valeurs_exactes(): void
    {
        $valeurs = [['exacte' => '89/7', 'officielle' => '13', 'base' => '20'], ['exacte' => '69/7', 'officielle' => '10', 'base' => '20']];

        // (89/7 + 69/7) / 2 = 79/7 ; avec les valeurs affichées, on aurait 11,50.
        $this->assertSame('11.29', Statistiques::resumer($valeurs, '20', '10', [], ModePresentation::Arrondi, 2)['moyenne']);
    }

    public function test_sans_seuil_ou_sans_eleve_il_n_y_a_pas_de_taux(): void
    {
        $this->assertSame([null, null], [$this->resumer(['12'], null)['taux'], $this->resumer(['12'], null)['reussites']]);
        $vide = $this->resumer([]);
        $this->assertSame([0, null, null], [$vide['effectif'], $vide['moyenne'], $vide['taux']]);
    }

    public function test_les_resultats_se_ramenent_a_la_meme_base(): void
    {
        $r = $this->resumer(['12', '9'], '50', '100');

        $this->assertSame(['52.50', 1, [1, 1]], [$r['moyenne'], $r['reussites'], array_column($r['repartition'], 'effectif')]);
    }
}
