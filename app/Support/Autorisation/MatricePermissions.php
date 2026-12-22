<?php

namespace App\Support\Autorisation;

/**
 * Liste des permissions techniques « module.action », une par ligne de la matrice MP-001 § 3.
 * Les trois opérations interdites à tous (modifier les archives, modifier ou effacer l'audit)
 * n'ont volontairement aucune permission.
 *
 * Les cinq lettres suivent l'ordre de PROFILS. Seuls A et P sont donnés d'office :
 * A autorisé dans son périmètre, P limité à ses propres données, C seulement par octroi explicite
 * (refus par défaut, SEC-001), N non autorisé. Exception : CONSULTATIONS_ENSEIGNANT (décision 0009).
 */
final class MatricePermissions
{
    /** Rôles de référence (MP-001 § 1.2). */
    public const PROFILS = ['proviseur', 'administrateur_delegue', 'enseignant', 'eleve', 'parent'];

    /** Lignes « C » données d'office aux enseignants, dans la limite de leurs affectations (décision 0009). */
    public const CONSULTATIONS_ENSEIGNANT = [
        'eleves.consulter',
        'eleves.consulter_historique',
        'inscriptions.consulter',
        'examens.consulter',
        'examens.consulter_resultats',
        'resultats.consulter',
        'resultats.consulter_classements',
        'documents.consulter_bulletins',
        'publications.consulter',
        'statistiques.consulter_classe',
        'statistiques.consulter_matiere',
    ];

    private const MATRICE = [
        // Administration générale (MP-001 § 3.1)
        'utilisateurs.consulter' => ['Consulter les utilisateurs', 'ACNNN'],
        'utilisateurs.creer_administrateur' => ['Créer un administrateur', 'ANNNN'],
        'utilisateurs.creer_enseignant' => ['Créer un enseignant', 'ACNNN'],
        'utilisateurs.creer_compte_eleve' => ['Créer un compte élève', 'ACNNN'],
        'utilisateurs.creer_compte_parent' => ['Créer un compte parent', 'ACNNN'],
        'utilisateurs.modifier' => ['Modifier les informations utilisateur', 'ACNNN'],
        'utilisateurs.desactiver' => ['Désactiver un compte', 'ACNNN'],
        'utilisateurs.reinitialiser_acces' => ['Réinitialiser un accès', 'ACNNN'],
        'profils.creer' => ['Créer un profil administratif', 'ANNNN'],
        'profils.modifier' => ['Modifier un profil administratif', 'ANNNN'],
        'permissions.attribuer' => ['Attribuer des permissions', 'ACNNN'],
        'permissions.deleguer' => ['Déléguer des permissions', 'ACNNN'],

        // Configuration de l’établissement (MP-001 § 3.2)
        'configuration.consulter' => ['Consulter la configuration', 'AACNN'],
        'configuration.modifier_identite' => ['Modifier l’identité de l’établissement', 'ACNNN'],
        'configuration.modifier_parametres' => ['Modifier les paramètres généraux', 'ACNNN'],
        'configuration.configurer_niveaux' => ['Configurer les niveaux', 'ACNNN'],
        'configuration.configurer_series' => ['Configurer les séries et filières', 'ACNNN'],
        'configuration.configurer_classes' => ['Configurer les classes', 'ACNNN'],
        'configuration.configurer_matieres' => ['Configurer les matières', 'ACNNN'],
        'configuration.configurer_baremes' => ['Configurer les barèmes', 'ACNNN'],
        'configuration.configurer_coefficients' => ['Configurer les coefficients', 'ACNNN'],
        'configuration.configurer_calcul' => ['Configurer les règles de calcul', 'ACNNN'],
        'configuration.configurer_bulletins' => ['Configurer les modèles de bulletins', 'ACNNN'],

        // Gestion des années scolaires (MP-001 § 3.3)
        'annees.consulter' => ['Consulter les années scolaires', 'AAAPP'],
        'annees.creer' => ['Créer une année scolaire', 'ACNNN'],
        'annees.preparer' => ['Préparer une nouvelle année', 'ACNNN'],
        'annees.reprendre' => ['Reprendre une configuration', 'ACNNN'],
        'annees.activer' => ['Activer une année', 'ACNNN'],
        'annees.controler_cloture' => ['Contrôler les conditions de clôture', 'AANNN'],
        'annees.cloturer' => ['Clôturer une année', 'ANNNN'],
        'annees.demander_reouverture' => ['Demander une réouverture', 'ACNNN'],
        'annees.autoriser_reouverture' => ['Autoriser une réouverture', 'ANNNN'],

        // Gestion des élèves et inscriptions (MP-001 § 3.4)
        'eleves.consulter' => ['Consulter un dossier élève', 'AACPP'],
        'eleves.creer' => ['Créer un dossier élève', 'AANNN'],
        'eleves.modifier' => ['Modifier un dossier élève', 'ACNNN'],
        'inscriptions.valider' => ['Valider une inscription', 'ACNNN'],
        'inscriptions.consulter' => ['Consulter les inscriptions', 'AACPP'],
        'eleves.changer_classe' => ['Changer un élève de classe', 'ACNNN'],
        'eleves.traiter_transfert' => ['Traiter une demande de transfert', 'ACNNN'],
        'eleves.enregistrer_depart' => ['Enregistrer un départ', 'ACNNN'],
        'eleves.reinscrire' => ['Réinscrire un ancien élève', 'ACNNN'],
        'eleves.consulter_historique' => ['Consulter l’historique scolaire', 'AACPP'],
        'eleves.exporter' => ['Exporter une liste d’élèves', 'ACNNN'],

        // Gestion des parents et tuteurs (MP-001 § 3.5)
        'parents.consulter' => ['Consulter les dossiers parents', 'AANNP'],
        'parents.creer' => ['Créer un dossier parent', 'ACNNN'],
        'parents.modifier' => ['Modifier un dossier parent', 'ACNNP'],
        'parents.associer' => ['Associer un parent à un élève', 'ACNNN'],
        'parents.dissocier' => ['Retirer une association', 'ACNNN'],
        'parents.consulter_enfants' => ['Consulter les enfants associés', 'AANNP'],
        'parents.consulter_resultats_enfants' => ['Consulter les résultats des enfants', 'AACNP'],

        // Gestion des enseignants et affectations (MP-001 § 3.6)
        'enseignants.consulter' => ['Consulter les enseignants', 'AACNN'],
        'enseignants.creer' => ['Créer un enseignant', 'ACNNN'],
        'enseignants.modifier' => ['Modifier un dossier enseignant', 'ACNNN'],
        'affectations.creer' => ['Affecter un enseignant', 'ACNNN'],
        'affectations.modifier' => ['Modifier une affectation', 'ACNNN'],
        'affectations.remplacer' => ['Remplacer un enseignant', 'ACNNN'],
        'affectations.consulter_les_siennes' => ['Consulter ses affectations', 'AAPNN'],
        'affectations.consulter_toutes' => ['Consulter les affectations globales', 'ACNNN'],

        // Gestion des examens (MP-001 § 3.7)
        'examens.consulter' => ['Consulter les examens', 'AACPP'],
        'examens.creer' => ['Créer un examen', 'ACNNN'],
        'examens.modifier' => ['Modifier un examen', 'ACNNN'],
        'examens.configurer_sessions' => ['Configurer les sessions', 'ACNNN'],
        'examens.definir_participants' => ['Définir les participants', 'ACNNN'],
        'examens.enregistrer_absences' => ['Enregistrer les absences', 'ACCNN'],
        'examens.creer_rattrapage' => ['Créer un examen de rattrapage', 'ACNNN'],
        'examens.consulter_resultats' => ['Consulter les résultats d’un examen', 'AACPP'],
        'examens.cloturer' => ['Clôturer un examen', 'ACNNN'],

        // Saisie et gestion des notes (MP-001 § 3.8)
        'notes.consulter_toutes' => ['Consulter toutes les notes', 'ACNNN'],
        'notes.consulter' => ['Consulter les notes de sa classe/matière', 'AAANN'],
        'notes.saisir' => ['Saisir des notes', 'ACANN'],
        'notes.modifier' => ['Modifier une note en saisie', 'ACANN'],
        'notes.soumettre' => ['Soumettre les notes au contrôle', 'ACANN'],
        'notes.controler' => ['Contrôler les notes', 'AANNN'],
        'notes.signaler_anomalie' => ['Signaler une anomalie', 'AAANN'],
        'notes.valider' => ['Valider les notes', 'ACNNN'],
        'notes.verrouiller' => ['Verrouiller les notes', 'ACNNN'],
        'notes.deverrouiller' => ['Déverrouiller les notes', 'ACNNN'],
        'notes.corriger' => ['Corriger une note verrouillée', 'ACNNN'],
        'notes.consulter_les_siennes' => ['Consulter ses propres notes', 'NNNPN'],
        'notes.consulter_enfants' => ['Consulter les notes de ses enfants', 'NNNNP'],

        // Calcul des résultats et classements (MP-001 § 3.9)
        'resultats.configurer_methodes' => ['Configurer les méthodes de calcul', 'ACNNN'],
        'resultats.calculer' => ['Déclencher un calcul', 'ACNNN'],
        'resultats.consulter' => ['Consulter les résultats calculés', 'AACPP'],
        'resultats.verifier_anomalies' => ['Vérifier les anomalies', 'ACNNN'],
        'resultats.valider' => ['Valider les résultats', 'ACNNN'],
        'resultats.generer_classements' => ['Générer les classements', 'ACNNN'],
        'resultats.consulter_classements' => ['Consulter les classements', 'AACPP'],
        'resultats.exporter' => ['Exporter les résultats', 'ACCNN'],

        // Délibérations et décisions scolaires (MP-001 § 3.10)
        'deliberations.consulter' => ['Consulter les dossiers de délibération', 'ACCNN'],
        'deliberations.preparer' => ['Préparer une délibération', 'ACCNN'],
        'deliberations.proposer' => ['Proposer une décision', 'ACCNN'],
        'deliberations.participer' => ['Participer à une délibération collective', 'ACCNN'],
        'deliberations.valider' => ['Valider une décision finale', 'ANNNN'],
        'deliberations.modifier_decision' => ['Modifier une décision validée', 'ACNNN'],
        'deliberations.consulter_sa_decision' => ['Consulter sa décision', 'NNNPN'],
        'deliberations.consulter_decision_enfant' => ['Consulter la décision de son enfant', 'NNNNP'],

        // Gestion documentaire (MP-001 § 3.11)
        'documents.consulter_bulletins' => ['Consulter les bulletins', 'AACPP'],
        'documents.generer_bulletins' => ['Générer les bulletins', 'ACNNN'],
        'documents.generer_releves' => ['Générer les relevés de notes', 'ACCPP'],
        'documents.generer_listes' => ['Générer les listes de classe', 'ACCNN'],
        'documents.generer_proces_verbaux' => ['Générer les procès-verbaux', 'ACCNN'],
        'documents.exporter_statistiques' => ['Exporter les statistiques', 'ACNNN'],
        'documents.modifier_modeles' => ['Modifier les modèles documentaires', 'ACNNN'],
        'documents.consulter_les_siens' => ['Consulter ses propres documents', 'NNNPN'],
        'documents.consulter_enfants' => ['Consulter les documents de ses enfants', 'NNNNP'],

        // Publication des résultats (MP-001 § 3.12)
        'publications.preparer' => ['Préparer une publication', 'ACNNN'],
        'publications.controler' => ['Contrôler les conditions de publication', 'AANNN'],
        'publications.publier' => ['Publier les résultats', 'ACNNN'],
        'publications.programmer' => ['Programmer une publication', 'ACNNN'],
        'publications.suspendre' => ['Suspendre une publication', 'ACNNN'],
        'publications.retirer' => ['Retirer une publication', 'ACNNN'],
        'publications.consulter' => ['Consulter les résultats publiés', 'AACPP'],

        // Notifications et communication (MP-001 § 3.13)
        'notifications.configurer' => ['Configurer les notifications', 'ACNNN'],
        'notifications.consulter' => ['Consulter les notifications reçues', 'PPPPP'],
        'notifications.envoyer_administrative' => ['Envoyer une notification administrative', 'ACNNN'],
        'notifications.envoyer_pedagogique' => ['Envoyer une notification pédagogique', 'ACCNN'],
        'notifications.consulter_historique' => ['Consulter l’historique global', 'ACNNN'],
        'notifications.gerer_preferences' => ['Gérer ses préférences', 'PPPPP'],

        // Tableaux de bord et statistiques (MP-001 § 3.14)
        'statistiques.consulter_tableau_bord' => ['Consulter le tableau de bord global', 'ACNNN'],
        'statistiques.consulter_etablissement' => ['Consulter les statistiques de l’établissement', 'ACNNN'],
        'statistiques.consulter_classe' => ['Consulter les performances d’une classe', 'ACCNN'],
        'statistiques.consulter_matiere' => ['Consulter les performances d’une matière', 'ACCNN'],
        'statistiques.comparer_annees' => ['Comparer plusieurs années scolaires', 'ACNNN'],
        'statistiques.consulter_son_evolution' => ['Consulter son évolution scolaire', 'NNNPN'],
        'statistiques.consulter_evolution_enfant' => ['Consulter l’évolution de son enfant', 'NNNNP'],
        'statistiques.exporter' => ['Exporter les rapports statistiques', 'ACCNN'],

        // Archives et historique (MP-001 § 3.15)
        'archives.consulter' => ['Consulter les archives globales', 'ACNNN'],
        'archives.consulter_pedagogiques' => ['Consulter les archives pédagogiques autorisées', 'ACCNN'],
        'archives.consulter_son_historique' => ['Consulter son historique scolaire', 'NNNPN'],
        'archives.consulter_historique_enfant' => ['Consulter l’historique de son enfant', 'NNNNP'],
        'archives.consulter_anciens_bulletins' => ['Consulter les anciennes versions de bulletins', 'ACCPP'],
        'archives.corriger' => ['Déclencher une procédure de correction', 'ACNNN'],

        // Journal d’audit (MP-001 § 3.16)
        'audit.consulter' => ['Consulter le journal global', 'ACNNN'],
        'audit.consulter_ses_operations' => ['Consulter les traces de ses opérations', 'ACCNN'],
        'audit.consulter_notes' => ['Consulter les traces de modification des notes', 'ACNNN'],
        'audit.consulter_permissions' => ['Consulter les changements de permissions', 'ANNNN'],

        // Sauvegarde et restauration (MP-001 § 3.17)
        'sauvegardes.consulter' => ['Consulter l’état des sauvegardes', 'ACNNN'],
        'sauvegardes.declencher' => ['Déclencher une sauvegarde', 'ACNNN'],
        'sauvegardes.verifier' => ['Vérifier une sauvegarde', 'ACNNN'],
        'sauvegardes.restaurer' => ['Restaurer une sauvegarde', 'CNNNN'],
        'sauvegardes.consulter_restaurations' => ['Consulter l’historique des restaurations', 'ANNNN'],
    ];

    /** @return array<string, string> nom de la permission => description */
    public static function descriptions(): array
    {
        return array_map(fn (array $ligne): string => $ligne[0], self::MATRICE);
    }

    public static function existe(string $permission): bool
    {
        return isset(self::MATRICE[$permission]);
    }

    /** Lettre de la matrice (A, C, P ou N) pour un profil de référence. */
    public static function niveau(string $permission, string $profil): string
    {
        return self::MATRICE[$permission][1][array_search($profil, self::PROFILS, true)];
    }

    /** @return list<string> permissions données d'office à un profil */
    public static function accordeesA(string $profil): array
    {
        return array_values(array_filter(
            array_keys(self::MATRICE),
            fn (string $permission): bool => in_array(self::niveau($permission, $profil), ['A', 'P'], true)
                || ($profil === 'enseignant' && in_array($permission, self::CONSULTATIONS_ENSEIGNANT, true)),
        ));
    }
}
