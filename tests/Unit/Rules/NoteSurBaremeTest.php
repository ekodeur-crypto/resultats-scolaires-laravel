<?php

namespace Tests\Unit\Rules;

use App\Rules\NoteSurBareme;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Contrôle d'une note dans son barème d'origine (F-NOT-002, RB-NOT-002). */
class NoteSurBaremeTest extends TestCase
{
    #[DataProvider('notesAcceptees')]
    public function test_accepts_a_note_within_the_scale(int $bareme, string $note): void
    {
        $this->assertSame([], $this->erreurs($bareme, $note));
    }

    /** @return iterable<string, array{int, string}> */
    public static function notesAcceptees(): iterable
    {
        yield 'zéro' => [20, '0'];
        yield 'virgule' => [20, '14,5'];
        yield 'point' => [20, '14.25'];
        yield 'maximum' => [20, '20'];
        yield 'maximum avec décimales nulles' => [20, '20,00'];
        yield 'barème de 40' => [40, '35'];
        yield 'barème de 100' => [100, '100'];
    }

    #[DataProvider('notesRefusees')]
    public function test_rejects_a_note_outside_the_scale_or_badly_written(int $bareme, mixed $note): void
    {
        $this->assertSame(["Note entre 0 et {$bareme}."], $this->erreurs($bareme, $note));
    }

    /** @return iterable<string, array{int, mixed}> */
    public static function notesRefusees(): iterable
    {
        yield 'au-dessus' => [20, '99'];
        yield 'juste au-dessus' => [20, '20,01'];
        yield 'au-dessus du barème de 10' => [10, '12'];
        yield 'négative' => [20, '-1'];
        yield 'trois décimales' => [20, '12,345'];
        yield 'texte' => [20, 'abc'];
        yield 'retour à la ligne' => [20, "12\n"];
        yield 'tableau' => [20, ['12']];
    }

    /** @return list<string> */
    private function erreurs(int $bareme, mixed $note): array
    {
        $erreurs = [];
        (new NoteSurBareme($bareme))->validate('note', $note, function (string $message) use (&$erreurs): void {
            $erreurs[] = $message;
        });

        return $erreurs;
    }
}
