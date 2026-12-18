<?php

namespace App\Enums;

/**
 * Décision de délibération pour un élève (maquette 30).
 * Libellés repris de la maquette : à confirmer avec RM-001 (voir ETAT.md, décisions en attente).
 */
enum DecisionDeliberation: string
{
    case Admis = 'admis';
    case PassageConditionnel = 'passage_conditionnel';
    case Redoublant = 'redoublant';

    public function libelle(): string
    {
        return match ($this) {
            self::Admis => 'Admis',
            self::PassageConditionnel => 'Passage conditionnel',
            self::Redoublant => 'Redoublant',
        };
    }

    /** @return array<string, string> valeur => libellé, pour <x-ui.select> */
    public static function options(): array
    {
        return array_column(
            array_map(fn (self $d): array => [$d->value, $d->libelle()], self::cases()),
            1,
            0,
        );
    }
}
