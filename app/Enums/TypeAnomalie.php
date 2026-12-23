<?php

namespace App\Enums;

/** Ce qui se voit dans une feuille de notes, ou ce qu'une personne y signale (F-NOT-003, F-NOT-006). */
enum TypeAnomalie: string
{
    case PresenceNonRelevee = 'presence_non_relevee';
    case NoteManquante = 'note_manquante';
    case HorsBareme = 'hors_bareme';
    case NoteSansPresence = 'note_sans_presence';
    case Signalee = 'signalee';

    public function libelle(): string
    {
        return match ($this) {
            self::PresenceNonRelevee => 'Présence non relevée',
            self::NoteManquante => 'Note manquante',
            self::HorsBareme => 'Note hors barème',
            self::NoteSansPresence => 'Note d’un élève non présent',
            self::Signalee => 'Anomalie signalée',
        };
    }

    /** Une dérogation laisse passer une note oubliée, jamais une présence inconnue. */
    public function niveau(): NiveauControle
    {
        return in_array($this, [self::PresenceNonRelevee, self::NoteSansPresence], true)
            ? NiveauControle::Bloquant
            : NiveauControle::Avertissement;
    }

    /** Aucune valeur pour cet élève. */
    public function estManquante(): bool
    {
        return in_array($this, [self::PresenceNonRelevee, self::NoteManquante], true);
    }
}
