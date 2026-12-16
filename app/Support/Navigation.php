<?php

namespace App\Support;

/**
 * Source unique des points d'entrée de l'interface : les espaces (page « Choisir votre espace »)
 * et le menu de la barre latérale de chaque espace. Les gabarits lisent ces tableaux ; aucune
 * vue ne doit redéfinir un menu à la main.
 *
 * Un lien sans `route` correspond à un écran du canevas pas encore construit : il s'affiche,
 * mais désactivé (voir layouts/parts/lien-menu). Dès qu'un écran existe, on renseigne sa route.
 *
 * MAQUETTE (lot 0) : tous les espaces et tous les liens sont visibles. Au lot 1, chaque lien
 * sera filtré par les permissions de l'utilisateur (Autorisation::peut()). Masquer un lien
 * ne protège rien : la Policy de la route reste obligatoire (SEC-002).
 */
final class Navigation
{
    /**
     * Les espaces proposés après la connexion (maquette 2 · Choix de l'espace).
     *
     * @return list<array{cle: string, titre: string, description: string, icone: string, route: ?string}>
     */
    public static function espaces(): array
    {
        return [
            ['cle' => 'administration', 'titre' => 'Administration', 'description' => 'Gérer l’établissement', 'icone' => 'building', 'route' => 'administration.accueil'],
            ['cle' => 'enseignant', 'titre' => 'Espace enseignant', 'description' => 'Mes classes et mes notes', 'icone' => 'book-open', 'route' => 'enseignant.classes.index'],
            ['cle' => 'parent', 'titre' => 'Espace parent', 'description' => 'Suivre les résultats de ses enfants', 'icone' => 'users', 'route' => null],
            ['cle' => 'eleve', 'titre' => 'Espace élève', 'description' => 'Consulter ses résultats', 'icone' => 'user', 'route' => null],
        ];
    }

    /**
     * Menu de l'espace administration (maquette 7 · Tableau de bord), par groupes.
     *
     * @return list<array{titre: ?string, liens: list<array{libelle: string, icone: string, route: ?string, actif: ?string}>}>
     */
    public static function administration(): array
    {
        return [
            ['titre' => null, 'liens' => [
                self::lien('Accueil', 'home', 'administration.accueil'),
                self::lien('Statistiques', 'chart'),
            ]],
            ['titre' => 'Résultats', 'liens' => [
                self::lien('Examens', 'file-text'),
                self::lien('Notes', 'clipboard', 'administration.notes.index', 'administration.notes.*'),
                self::lien('Délibérations', 'users'),
                self::lien('Documents', 'file'),
                self::lien('Publications', 'send', 'administration.publication.index', 'administration.publication.*'),
            ]],
            ['titre' => 'Établissement', 'liens' => [
                self::lien('Élèves', 'user'),
                self::lien('Enseignants', 'pencil'),
                self::lien('Organisation', 'layers'),
                self::lien('Années scolaires', 'calendar'),
            ]],
            ['titre' => 'Administration', 'liens' => [
                self::lien('Accès', 'key'),
                self::lien('Configuration', 'settings'),
                self::lien('Archives et audit', 'archive'),
            ]],
        ];
    }

    /**
     * Menu de l'espace enseignant (maquette 12 · Mes classes) : un seul groupe, sans titre.
     *
     * @return list<array{titre: ?string, liens: list<array{libelle: string, icone: string, route: ?string, actif: ?string}>}>
     */
    public static function enseignant(): array
    {
        return [
            ['titre' => null, 'liens' => [
                self::lien('Mes classes', 'layout', 'enseignant.classes.index'),
                self::lien('Saisie des notes', 'clipboard', 'enseignant.saisie.index', 'enseignant.saisie.*'),
                self::lien('Appréciations', 'pencil'),
            ]],
        ];
    }

    /**
     * @param  ?string  $route  nom de la route ; null = écran pas encore construit
     * @param  ?string  $actif  motif routeIs() qui rend le lien actif (par défaut : la route elle-même)
     * @return array{libelle: string, icone: string, route: ?string, actif: ?string}
     */
    private static function lien(string $libelle, string $icone, ?string $route = null, ?string $actif = null): array
    {
        return ['libelle' => $libelle, 'icone' => $icone, 'route' => $route, 'actif' => $actif ?? $route];
    }
}
