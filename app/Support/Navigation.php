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
            ['cle' => 'parent', 'titre' => 'Espace parent', 'description' => 'Suivre les résultats de ses enfants', 'icone' => 'users', 'route' => 'parent.enfants'],
            ['cle' => 'eleve', 'titre' => 'Espace élève', 'description' => 'Consulter ses résultats', 'icone' => 'user', 'route' => 'eleve.accueil'],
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
                self::lien('Statistiques', 'chart', 'administration.statistiques'),
            ]],
            ['titre' => 'Résultats', 'liens' => [
                self::lien('Examens', 'file-text', 'administration.examens.index', 'administration.examens.*'),
                self::lien('Notes', 'clipboard', 'administration.notes.index', 'administration.notes.*'),
                self::lien('Délibérations', 'users', 'administration.deliberations.index', 'administration.deliberations.*'),
                self::lien('Documents', 'file', 'administration.documents.index'),
                self::lien('Publications', 'send', 'administration.publication.historique', 'administration.publication.*'),
            ]],
            ['titre' => 'Établissement', 'liens' => [
                self::lien('Élèves', 'user', 'administration.eleves.index', 'administration.eleves.*'),
                self::lien('Enseignants', 'pencil', 'administration.enseignants.index'),
                self::lien('Organisation', 'layers', 'administration.organisation.index'),
                self::lien('Années scolaires', 'calendar', 'administration.annees.index', 'administration.annees.*'),
            ]],
            ['titre' => 'Administration', 'liens' => [
                self::lien('Accès', 'key', 'administration.acces.index', 'administration.acces.*'),
                self::lien('Configuration', 'settings', 'administration.configuration.index', 'administration.configuration.*'),
                self::lien('Archives et audit', 'archive', 'administration.archives.index'),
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
                self::lien('Appréciations', 'pencil', 'enseignant.appreciations.index'),
            ]],
        ];
    }

        /**
     * Barre d'onglets de l'espace élève (maquette 16), affichée en bas de l'écran.
     * `pastille` : point d'alerte sur l'onglet (notifications non lues).
     *
     * @return list<array{titre: ?string, liens: list<array{libelle: string, icone: string, route: ?string, actif: ?string, pastille?: bool}>}>
     */
    public static function eleve(): array
    {
        return [
            ['titre' => null, 'liens' => [
                self::lien('Accueil', 'home', 'eleve.accueil'),
                self::lien('Résultats', 'clipboard', 'eleve.resultats.index', 'eleve.resultats.*'),
                self::lien('Historique', 'history', 'eleve.historique'),
                self::lien('Notifications', 'bell', 'eleve.notifications.index') + ['pastille' => DonneesDemoEleve::nonLues() > 0],
            ]],
        ];
    }

    /**
     * Barre d'onglets de l'espace parent (maquette 21) : un seul groupe, affiché en bas de l'écran.
     * Les liens « Résultats » et « Documents » ouvrent le premier enfant ; le sélecteur de la page change d'enfant.
     *
     * @return list<array{titre: ?string, liens: list<array{libelle: string, icone: string, route: ?string, actif: ?string}>}>
     */
    public static function parent(): array
    {
        return [
            ['titre' => null, 'liens' => [
                self::lien('Résultats', 'clipboard', 'parent.resultats'),
                self::lien('Documents', 'file', 'parent.documents'),
                self::lien('Notifications', 'bell', 'parent.notifications'),
            ]],
        ];
    }

        /**
     * Menu réduit de l'administrateur délégué (maquette « Administrateur délégué · Accueil »).
     * MAQUETTE : au lot 1, ce sera le menu Administration filtré par les permissions de l'utilisateur.
     *
     * @return list<array{titre: ?string, liens: list<array{libelle: string, icone: string, route: ?string, actif: ?string}>}>
     */
    public static function delegue(): array
    {
        return [
            ['titre' => null, 'liens' => [
                self::lien('Accueil', 'home', 'administration.delegue.accueil'),
            ]],
            ['titre' => 'Résultats', 'liens' => [
                self::lien('Notes', 'clipboard', 'administration.notes.index', 'administration.notes.*'),
                self::lien('Documents', 'file', 'administration.documents.index'),
            ]],
            ['titre' => 'Établissement', 'liens' => [
                self::lien('Élèves', 'user', 'administration.eleves.index', 'administration.eleves.*'),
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
