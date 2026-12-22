<?php

namespace App\Support\Eleves;

use App\Models\Eleve;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Dossiers qui pourraient être ceux du même élève (F-ELE-002, RB-ELE-002). Signale, ne fusionne jamais :
 * même identifiant administratif, même nom complet, ou même date de naissance avec un nom proche.
 */
final class RechercheDoublons
{
    /**
     * @param  array{nom: string, prenoms: string, date_naissance: string, identifiant_administratif?: ?string}  $identite
     * @return Collection<int, Eleve> nom, prénoms, date de naissance et matricule seulement
     */
    public static function pour(array $identite, ?Eleve $sauf = null): Collection
    {
        $nom = self::cle($identite['nom']);
        $complet = self::cle($identite['nom'].' '.$identite['prenoms']);
        $identifiant = self::cle($identite['identifiant_administratif'] ?? '');

        return Eleve::query()
            ->select(['id', 'nom', 'prenoms', 'date_naissance', 'matricule', 'identifiant_administratif'])
            ->whereNull('fusionne_dans_id')
            ->when($sauf, fn ($q) => $q->whereKeyNot($sauf->getKey()))
            ->orderBy('id')->get()
            ->filter(function (Eleve $eleve) use ($nom, $complet, $identifiant, $identite): bool {
                $autre = self::cle($eleve->nom.' '.$eleve->prenoms);

                return ($identifiant !== '' && self::cle($eleve->identifiant_administratif ?? '') === $identifiant)
                    || $autre === $complet
                    || ($eleve->date_naissance->toDateString() === $identite['date_naissance']
                        && (self::cle($eleve->nom) === $nom || levenshtein($autre, $complet) <= 2));
            })->values();
    }

    /** Sans accent, majuscule ni ponctuation, mots triés : « AMÉ Koffi » = « Koffi Ame ». */
    private static function cle(string $texte): string
    {
        $mots = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($texte)), flags: PREG_SPLIT_NO_EMPTY);
        sort($mots);

        return implode(' ', $mots);
    }
}
