<?php

namespace App\Support\Autorisation;

use App\Models\User;

/**
 * Permission demandée pour ouvrir chaque page des espaces (SEC-001, SEC-002). Le middleware AccesPage,
 * le menu et la directive @page lisent cette seule liste.
 *
 * Plusieurs permissions : une seule suffit (page à onglets, chaque onglet a la sienne). Liste vide : page
 * ouverte à tout l'espace. Page absente : refusée. Les actions gardent leur propre contrôle.
 */
final class PermissionsPages
{
    public const CREATION_COMPTE = [
        'utilisateurs.creer_administrateur',
        'utilisateurs.creer_enseignant',
        'utilisateurs.creer_compte_eleve',
        'utilisateurs.creer_compte_parent',
    ];

    private const PAGES = [
        // L'accueil renvoie vers l'accueil délégué quand le tableau de bord global n'est pas permis.
        'administration.accueil' => [],
        'administration.delegue.accueil' => [],
        'administration.statistiques' => ['statistiques.consulter_etablissement'],
        'administration.examens.index' => ['examens.consulter'],
        'administration.examens.create' => ['examens.creer'],
        'administration.examens.show' => ['examens.consulter'],
        'administration.notes.index' => ['notes.consulter'],
        'administration.notes.show' => ['notes.consulter'],
        'administration.notes.valider' => ['notes.valider'],
        'administration.notes.correction' => ['notes.corriger'],
        'administration.notes.rattrapages' => ['examens.consulter'],
        'administration.deliberations.index' => ['deliberations.consulter'],
        'administration.deliberations.show' => ['deliberations.consulter'],
        'administration.documents.index' => ['documents.consulter_bulletins'],
        'administration.publication.index' => ['publications.preparer'],
        'administration.publication.historique' => ['publications.consulter'],
        'administration.publication.correction' => ['archives.corriger'],
        'administration.eleves.index' => ['eleves.consulter', 'parents.consulter', 'inscriptions.consulter'],
        'administration.eleves.create' => ['eleves.creer'],
        'administration.eleves.show' => ['eleves.consulter'],
        'administration.eleves.classe' => ['eleves.changer_classe'],
        'administration.eleves.parents.enfants' => ['parents.associer'],
        'administration.enseignants.index' => ['enseignants.consulter', 'affectations.consulter_toutes', 'affectations.remplacer'],
        'administration.organisation.index' => ['configuration.consulter'],
        'administration.annees.index' => ['annees.consulter'],
        'administration.annees.create' => ['annees.creer'],
        'administration.annees.promotions' => ['annees.preparer'],
        'administration.annees.cloture' => ['annees.controler_cloture'],
        'administration.acces.index' => ['utilisateurs.consulter', 'profils.modifier', 'permissions.deleguer'],
        'administration.acces.create' => self::CREATION_COMPTE,
        'administration.acces.utilisateurs.show' => ['utilisateurs.consulter'],
        'administration.acces.utilisateurs.edit' => ['utilisateurs.modifier'],
        'administration.acces.profils.permissions' => ['profils.modifier'],
        'administration.configuration.index' => ['configuration.consulter'],
        'administration.configuration.bulletin' => ['configuration.configurer_bulletins'],
        'administration.configuration.notifications.historique' => ['notifications.consulter_historique'],
        'administration.archives.index' => ['archives.consulter', 'audit.consulter', 'sauvegardes.consulter'],

        'enseignant.classes.index' => ['affectations.consulter_les_siennes'],
        'enseignant.saisie.index' => ['notes.saisir'],
        'enseignant.saisie.show' => ['notes.saisir'],
        // MP-001 n'a pas de ligne « appréciations » : elles suivent la saisie des notes.
        'enseignant.appreciations.index' => ['notes.saisir'],

        'eleve.accueil' => ['notes.consulter_les_siennes'],
        'eleve.resultats.index' => ['notes.consulter_les_siennes'],
        'eleve.resultats.bulletin' => ['documents.consulter_les_siens'],
        'eleve.historique' => ['archives.consulter_son_historique'],
        'eleve.documents.telecharger' => ['documents.consulter_les_siens'],
        'eleve.notifications.index' => ['notifications.consulter'],

        'parent.enfants' => ['parents.consulter_enfants'],
        'parent.resultats' => ['parents.consulter_resultats_enfants'],
        'parent.documents' => ['documents.consulter_enfants'],
        'parent.documents.telecharger' => ['documents.consulter_enfants'],
        'parent.notifications' => ['notifications.consulter'],
    ];

    public static function autorise(User $compte, ?string $page): bool
    {
        $permissions = self::PAGES[$page] ?? null;

        return $permissions === [] || ($permissions !== null && $compte->canAny($permissions));
    }

    /** @return array<string, list<string>> */
    public static function toutes(): array
    {
        return self::PAGES;
    }
}
