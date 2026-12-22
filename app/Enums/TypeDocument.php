<?php

namespace App\Enums;

/** Type d'un modèle de document. */
enum TypeDocument: string
{
    case Bulletin = 'bulletin';
    case Releve = 'releve';
    case Liste = 'liste';
    case ProcesVerbal = 'proces_verbal';

    public function libelle(): string
    {
        return match ($this) {
            self::Bulletin => 'Bulletin',
            self::Releve => 'Relevé de notes',
            self::Liste => 'Liste',
            self::ProcesVerbal => 'Procès-verbal',
        };
    }
}
