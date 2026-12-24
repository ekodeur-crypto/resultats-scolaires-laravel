<?php

namespace Tests\Unit\Calcul;

use App\Calcul\ConditionEvaluee;
use App\Calcul\Progression;
use App\Enums\Comparaison;
use Brick\Math\BigRational;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** F-DEL-002, décision 0013 : le moteur compare et choisit, il ne connaît aucun seuil. */
class ProgressionTest extends TestCase
{
    /** @param  list<bool>  $attendus  pour 9,99 puis 10 puis 10,01, comparés à 10 */
    #[DataProvider('comparaisons')]
    public function test_une_comparaison_respecte_sa_limite(Comparaison $comparaison, array $attendus): void
    {
        $this->assertSame($attendus, array_map(
            fn (string $v): bool => (new ConditionEvaluee(BigRational::of($v), $comparaison, '10.00'))->vraie(), ['9.99', '10', '10.01']));
    }

    /** @return array<string, array{Comparaison, list<bool>}> */
    public static function comparaisons(): array
    {
        return [
            'au moins' => [Comparaison::AuMoins, [false, true, true]],
            'plus que' => [Comparaison::PlusQue, [false, false, true]],
            'au plus' => [Comparaison::AuPlus, [true, true, false]],
            'moins que' => [Comparaison::MoinsQue, [true, false, false]],
            'égal' => [Comparaison::Egal, [false, true, false]],
        ];
    }

    public function test_une_mesure_inconnue_ne_verifie_aucune_condition(): void
    {
        foreach (Comparaison::cases() as $comparaison) {
            $this->assertFalse((new ConditionEvaluee(null, $comparaison, '0'))->vraie());
        }
    }

    public function test_la_premiere_regle_entierement_vraie_gagne(): void
    {
        $vraie = new ConditionEvaluee(BigRational::of(1), Comparaison::Egal, '1');
        $fausse = new ConditionEvaluee(BigRational::of(1), Comparaison::Egal, '2');

        $this->assertSame(8, Progression::choisir([7 => [$vraie, $fausse], 8 => [$vraie, $vraie], 9 => [$vraie]]));
        $this->assertSame(9, Progression::choisir([7 => [$fausse], 9 => []]));
        $this->assertNull(Progression::choisir([7 => [$fausse]]));
        $this->assertNull(Progression::choisir([]));
    }
}
