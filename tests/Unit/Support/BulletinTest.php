<?php

namespace Tests\Unit\Support;

use App\Support\Bulletins\MiseEnPage;
use App\Support\Documents\EnLettres;
use Brick\Math\BigDecimal;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/** Présentation du bulletin et moyenne en lettres (F-DOC-001, décision 0017). */
class BulletinTest extends TestCase
{
    #[TestWith(['17,53', 'dix-sept virgule cinquante-trois'])]
    #[TestWith(['8,01', 'huit virgule zéro un'])]
    #[TestWith(['12,00', 'douze'])]
    #[TestWith(['0,71', 'zéro virgule soixante et onze'])]
    #[TestWith(['16,80', 'seize virgule quatre-vingts'])]
    #[TestWith(['9,91', 'neuf virgule quatre-vingt-onze'])]
    #[TestWith(['14,125', 'quatorze virgule cent vingt-cinq'])]
    #[TestWith(['12,3405', 'douze virgule trente-quatre zéro cinq'])]
    #[TestWith(['100', 'cent'])]
    public function test_une_moyenne_s_ecrit_en_lettres(string $nombre, string $attendu): void
    {
        $this->assertSame($attendu, EnLettres::ecrire($nombre));
    }

    public function test_les_blocs_etroits_se_placent_cote_a_cote(): void
    {
        $rangees = MiseEnPage::rangees(MiseEnPage::depart());

        $this->assertSame([1, 1, 1, 1, 3, 3, 1, 1], array_map(count(...), $rangees));
    }

    public function test_une_presentation_abimee_reste_lisible(): void
    {
        $mise = MiseEnPage::normaliser([
            'police' => ['x'], 'couleur' => 'red;}', 'groupes' => 'non',
            'blocs' => [['type' => 'notes', 'largeur' => 5], ['type' => 'notes'], ['type' => 'pirate'], 'texte'],
            'colonnes' => [['cle' => 'matiere', 'visible' => false], ['cle' => 'mot_de_passe', 'visible' => true]],
        ]);

        $this->assertSame(['normale', null, []], [$mise['police'], $mise['couleur'], $mise['groupes']]);
        $this->assertSame([['notes', 12]], array_map(fn (array $b): array => [$b['type'], $b['largeur']], array_values(array_filter($mise['blocs'], fn (array $b): bool => $b['visible']))));
        $this->assertSame(['matiere'], array_column(array_filter($mise['colonnes'], fn (array $c): bool => $c['visible']), 'cle'));
    }

    public function test_la_mention_suit_les_seuils_de_l_ecole(): void
    {
        $mise = MiseEnPage::normaliser(['seuils' => [['minimum' => '12', 'libelle' => 'Assez bien'], ['minimum' => '16,5', 'libelle' => 'Très bien'], ['minimum' => '', 'libelle' => '']]]);

        $this->assertSame(['Très bien', 'Assez bien', null], array_map(fn (string $m): ?string => MiseEnPage::mention($mise, BigDecimal::of($m)), ['16.5', '16.49', '11.99']));
    }

    /** L'aperçu suit la saisie : un seuil à moitié tapé ne doit pas le faire tomber. */
    #[TestWith(['16 ', 'Très bien'])]
    #[TestWith([' 16,5 ', 'Très bien'])]
    #[TestWith(['16.', null])]
    #[TestWith(['1e1', null])]
    #[TestWith(['abc', null])]
    public function test_un_seuil_en_cours_de_saisie_ne_fait_pas_echouer_l_apercu(string $saisi, ?string $attendu): void
    {
        $mise = MiseEnPage::normaliser(['seuils' => [['minimum' => $saisi, 'libelle' => 'Très bien']]]);

        $this->assertSame($attendu, MiseEnPage::mention($mise, BigDecimal::of('17')));
    }
}
