<?php

namespace App\Support\Documents;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Écrit une liste dans un classeur Excel (F-DOC-005). */
final class Excel
{
    public static function produire(Tableau $tableau, string $etablissement): string
    {
        $classeur = new Spreadsheet;
        $feuille = $classeur->getActiveSheet();
        $feuille->setTitle('Liste');
        $ligne = 0;

        foreach ([$etablissement, $tableau->titre, ...array_map(fn (string $cle, string $v): string => "{$cle} : {$v}", array_keys($tableau->entete), $tableau->entete)] as $texte) {
            self::ecrire($feuille, 1, ++$ligne, $texte);
        }

        $feuille->getStyle('A1:A2')->getFont()->setBold(true);
        $titres = $ligne + 2;
        $derniere = Coordinate::stringFromColumnIndex(count($tableau->colonnes));

        foreach ([$tableau->colonnes, ...$tableau->lignes] as $i => $cellules) {
            foreach ($cellules as $j => $cellule) {
                self::ecrire($feuille, $j + 1, $titres + $i, $cellule);
            }
        }

        $feuille->getStyle("A{$titres}:{$derniere}{$titres}")->getFont()->setBold(true);
        $feuille->freezePane('A'.($titres + 1));

        foreach (array_keys($tableau->colonnes) as $j) {
            $largeur = max(array_map(fn (array $l): int => mb_strlen((string) ($l[$j] ?? '')), [$tableau->colonnes, ...$tableau->lignes]));
            $feuille->getColumnDimensionByColumn($j + 1)->setWidth(min(45, $largeur + 3));
        }

        foreach ($tableau->remarques as $i => $remarque) {
            self::ecrire($feuille, 1, $titres + count($tableau->lignes) + 2 + $i, $remarque);
        }

        ob_start();
        (new Xlsx($classeur))->save('php://output');
        $classeur->disconnectWorksheets();

        return (string) ob_get_clean();
    }

    /** Un texte reste un texte : un nom qui commence par « = » ne devient jamais une formule. */
    private static function ecrire(Worksheet $feuille, int $colonne, int $ligne, string|int|Nombre|null $valeur): void
    {
        if ($valeur === null) {
            return;
        }

        $cellule = $feuille->getCell([$colonne, $ligne]);

        if (is_string($valeur)) {
            $cellule->setValueExplicit($valeur, DataType::TYPE_STRING);

            return;
        }

        $cellule->setValueExplicit($valeur instanceof Nombre ? $valeur->valeur : $valeur, DataType::TYPE_NUMERIC);

        if ($valeur instanceof Nombre && $valeur->decimales > 0) {
            $cellule->getStyle()->getNumberFormat()->setFormatCode('0.'.str_repeat('0', $valeur->decimales));
        }
    }
}
