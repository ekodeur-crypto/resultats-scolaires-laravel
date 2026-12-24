<?php

namespace App\Enums;

/** Événement qui déclenche une notification (RB-COM-001). */
enum Declencheur: string
{
    case PublicationResultat = 'publication_resultat';
    case BulletinDisponible = 'bulletin_disponible';
    case ResultatModifie = 'resultat_modifie';
    case ResultatSuspendu = 'resultat_suspendu';
    case DecisionProgression = 'decision_progression';
    case ChangementAdministratif = 'changement_administratif';

    public function libelle(): string
    {
        return match ($this) {
            self::PublicationResultat => 'Publication des résultats',
            self::BulletinDisponible => 'Bulletin disponible',
            self::ResultatModifie => 'Résultat modifié',
            self::ResultatSuspendu => 'Résultat suspendu ou retiré',
            self::DecisionProgression => 'Décision de progression',
            self::ChangementAdministratif => 'Changement administratif',
        };
    }
}
