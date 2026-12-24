<?php

namespace App\Support;

use App\Models\User;
use App\Support\Autorisation\Espaces;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Documentation de la plateforme : des fichiers Markdown de `docs/`, affichés sur /documentation.
 * Chaque compte ne lit que les guides de ses espaces ; la partie technique est réservée au proviseur (SEC-001, SEC-002).
 *
 * Un bloc de code « etapes » (une ligne « Titre | précision » par étape) s'affiche comme un schéma.
 */
final class Documentation
{
    /** Clé d'URL => titre du menu, fichier, espaces qui le lisent (vide = tous) ; `proviseur` = lui seul. */
    private const PAGES = [
        'fonctionnement' => ['Comment marche le site', 'guide/fonctionnement.md', []],
        'etapes' => ['Les grandes étapes', 'guide/etapes.md', ['administration', 'enseignant']],
        'administration' => ['Administration', 'guide/administration.md', ['administration']],
        'enseignant' => ['Enseignant', 'guide/enseignant.md', ['administration', 'enseignant']],
        'eleve' => ['Élève', 'guide/eleve.md', ['administration', 'eleve']],
        'parent' => ['Parent', 'guide/parent.md', ['administration', 'parent']],
        'technique' => ['Routes et opérations', 'api.md', ['proviseur']],
        'sauvegardes' => ['Sauvegardes et restauration', 'restauration.md', ['proviseur']],
    ];

    private const GROUPES = [
        'La plateforme' => ['fonctionnement', 'etapes'],
        'Guides par profil' => ['administration', 'enseignant', 'eleve', 'parent'],
        'Technique' => ['technique', 'sauvegardes'],
    ];

    public static function existe(string $page): bool
    {
        return isset(self::PAGES[$page]);
    }

    public static function autorise(User $compte, string $page): bool
    {
        $espaces = Espaces::pour($compte);
        $lecteurs = self::PAGES[$page][2] ?? null;

        return $espaces !== [] && match ($lecteurs) {
            null => false,
            [] => true,
            ['proviseur'] => $compte->hasRole('proviseur'),
            default => array_intersect($lecteurs, $espaces) !== [],
        };
    }

    /** @return array<string, array<string, string>> groupe => [page => titre], sans les pages interdites ni les groupes vides */
    public static function menu(User $compte): array
    {
        $menu = array_map(fn (array $pages): array => array_map(
            fn (string $page): string => self::PAGES[$page][0],
            array_filter(array_combine($pages, $pages), fn (string $page): bool => self::autorise($compte, $page)),
        ), self::GROUPES);

        return array_filter($menu);
    }

    /**
     * Une page mise en forme. Les liens vers une page que ce compte ne peut pas lire deviennent du texte.
     *
     * @return array{titre: string, html: string, sommaire: array<string, string>} sommaire : ancre => titre de partie
     */
    public static function lire(User $compte, string $page): array
    {
        $texte = File::get(base_path('docs/'.self::PAGES[$page][1]));
        $html = Str::markdown($texte, ['html_input' => 'escape', 'allow_unsafe_links' => false]);

        preg_match('#<h1>(.*?)</h1>#s', $html, $titre);
        $html = preg_replace('#<h1>.*?</h1>#s', '', $html, 1);
        $html = self::liens($compte, self::schemas($html));

        // Un tableau large défile dans son cadre, au clavier aussi.
        $html = str_replace(['<table>', '</table>'], ['<div class="doc-tableau" tabindex="0" role="region" aria-label="Tableau"><table>', '</table></div>'], $html);
        $html = str_replace('<pre>', '<pre tabindex="0">', $html);
        $html = str_replace('<th>', '<th scope="col">', $html);

        $sommaire = $ancres = [];
        $html = preg_replace_callback('#<h([2-4])>(.*?)</h\1>#s', function (array $m) use (&$sommaire, &$ancres): string {
            $nom = self::texte($m[2]);
            $ancre = Str::slug(str_replace('\\', ' ', $nom));
            $ancres[$ancre] = ($ancres[$ancre] ?? 0) + 1;
            $ancre .= $ancres[$ancre] > 1 ? '-'.$ancres[$ancre] : '';

            if ($m[1] === '2') {
                $sommaire[$ancre] = $nom;
            }

            return "<h{$m[1]} id=\"{$ancre}\">{$m[2]}</h{$m[1]}>";
        }, $html);

        return ['titre' => self::texte($titre[1] ?? self::PAGES[$page][0]), 'html' => $html, 'sommaire' => $sommaire];
    }

    /**
     * Parties qui contiennent tous les mots cherchés, sans tenir compte des accents ni des majuscules.
     *
     * @return list<array{page: string, titre_page: string, ancre: ?string, titre: string, extrait: string}>
     */
    public static function chercher(User $compte, string $recherche): array
    {
        $mots = preg_split('/\s+/', self::cle($recherche), -1, PREG_SPLIT_NO_EMPTY);
        $trouves = [];

        if ($mots === []) {
            return [];
        }

        foreach (array_merge(...array_values(self::menu($compte))) as $page => $titrePage) {
            $contenu = self::lire($compte, $page);

            foreach (preg_split('#(?=<h[2-4] id=")#', $contenu['html']) as $partie) {
                $entete = preg_match('#^<h[2-4] id="([^"]+)">(.*?)</h[2-4]>#s', $partie, $m) === 1;
                $titre = $entete ? self::texte($m[2]) : $contenu['titre'];
                $texte = self::texte($entete ? substr($partie, strlen($m[0])) : $partie);
                $cle = self::cle($titre.' '.$texte);

                if (collect($mots)->every(fn (string $mot): bool => str_contains($cle, $mot))) {
                    $trouves[] = [
                        'page' => $page, 'titre_page' => $titrePage, 'ancre' => $entete ? $m[1] : null, 'titre' => $titre,
                        'extrait' => Str::limit($texte, 160), 'rang' => str_contains(self::cle($titre), $mots[0]) ? 0 : 1,
                    ];
                }
            }
        }

        // Un mot trouvé dans un titre passe avant ; l'ordre du menu est gardé ensuite.
        return array_slice(collect($trouves)->sortBy('rang')->map(fn (array $t): array => collect($t)->except('rang')->all())->values()->all(), 0, 30);
    }

    private static function schemas(string $html): string
    {
        return preg_replace_callback('#<pre><code class="language-etapes">(.*?)</code></pre>#s', function (array $m): string {
            $etapes = array_map(function (string $ligne): string {
                [$titre, $precision] = array_pad(explode('|', $ligne, 2), 2, '');

                return '<li><strong>'.trim($titre).'</strong> <span>'.trim($precision).'</span></li>';
            }, explode("\n", trim($m[1])));

            return '<ol class="doc-etapes">'.implode('', $etapes).'</ol>';
        }, $html);
    }

    private static function liens(User $compte, string $html): string
    {
        $fichiers = array_combine(array_map(fn (array $p): string => basename($p[1]), self::PAGES), array_keys(self::PAGES));

        return preg_replace_callback('#<a href="([^":]+\.md)">(.*?)</a>#s', function (array $m) use ($compte, $fichiers): string {
            $page = $fichiers[basename($m[1])] ?? null;

            return $page !== null && self::autorise($compte, $page)
                ? '<a href="'.e(route('documentation.page', $page)).'">'.$m[2].'</a>'
                : $m[2];
        }, $html);
    }

    private static function texte(string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5)));
    }

    private static function cle(string $texte): string
    {
        return Str::lower(Str::ascii($texte));
    }
}
