<?php

namespace App\Enums;

/** Formats d'export (F-DOC-005). */
enum FormatExport: string
{
    case Pdf = 'pdf';
    case Excel = 'xlsx';

    public function libelle(): string
    {
        return match ($this) {
            self::Pdf => 'PDF',
            self::Excel => 'Excel',
        };
    }

    public function mime(): string
    {
        return match ($this) {
            self::Pdf => 'application/pdf',
            self::Excel => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        };
    }
}
