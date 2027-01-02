<?php

namespace App\Support\Interface;

use Illuminate\Validation\ValidationException;

/**
 * Transforme un refus d'opération en message lisible, sans nom technique de champ,
 * et y joint l'action qui permet de corriger (CF-001 § 5.4).
 */
final class Messages
{
    /**
     * @param  array{annee?: int|null, examen?: int|null}  $contexte
     * @return array{message: string, action: ?array{libelle: string, url: string}}
     */
    public static function depuisRefus(ValidationException $refus, array $contexte = []): array
    {
        $textes = [];
        $action = null;

        foreach ($refus->errors() as $champ => $messages) {
            foreach ($messages as $texte) {
                $textes[] = $texte;
            }

            $action ??= self::actionPour((string) $champ, $contexte, $messages[0] ?? null);
        }

        $uniques = array_values(array_unique($textes));

        return [
            'message' => $uniques === [] ? 'L’opération n’a pas pu être faite.' : implode(' ', $uniques),
            'action' => $action,
        ];
    }

    /**
     * @param  array{annee?: int|null, examen?: int|null}  $contexte
     * @return ?array{libelle: string, url: string}
     */
    public static function actionPour(string $champ, array $contexte = [], ?string $message = null): ?array
    {
        $cle = explode('.', $champ)[0];

        return match ($cle) {
            'periodes' => self::lien(
                'administration.annees.index',
                'Indiquer les dates',
                filled($contexte['annee'] ?? null) ? ['periodes' => $contexte['annee']] : [],
            ),
            'reprise' => self::lien('administration.annees.index', 'Voir les années'),
            'parametres' => self::lien('administration.configuration.index', 'Voir les règles de calcul', ['onglet' => 'calcul']),
            'modele' => self::lien('administration.configuration.bulletin', 'Ouvrir le modèle du bulletin'),
            'configuration', 'examen' => filled($contexte['examen'] ?? null)
                ? self::lien('administration.examens.show', 'Voir l’examen', ['examen' => $contexte['examen']])
                : self::lien('administration.examens.index', 'Voir les examens'),
            'note' => is_string($message) && str_contains($message, 'publiée')
                ? self::lien('administration.publication.correction', 'Demander une correction')
                : null,
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $parametres
     * @return array{libelle: string, url: string}
     */
    private static function lien(string $route, string $libelle, array $parametres = []): array
    {
        return ['libelle' => $libelle, 'url' => route($route, $parametres)];
    }
}
