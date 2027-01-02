---
projet: Résultats scolaires CS2A
source: PD-001 v1.0 (Plan de développement, Drive)
mise_a_jour: 2027-01-02
lot_en_cours: 1
tags: [cs2a, avancement]
---

# Avancement — Résultats scolaires CS2A

> [!info] Comment lire et tenir ce fichier
> - Tiré du **plan de développement PD-001** (document 06 du Drive) : lots, exigences, scénarios et jalons y sont repris à l'identique.
> - `- [ ]` à faire · `- [/]` en cours · `- [x]` fait. Une exigence n'est cochée que si ses critères d'acceptation (CF-001) sont vérifiés.
> - Un lot n'est **terminé** que si ses 8 conditions de fin de lot (PD-001 § 8.1) sont réunies et ses scénarios REC/AUT passent.
> - Mis à jour **à chaque fin de session** (commande `/fin-de-session`). Les décisions et le journal sont dans [[ETAT]].

## Vue d'ensemble

| Lot | Intitulé | Modules | Complexité | Statut |
|---|---|---|---|---|
| 0 | Cadrage et socle technique | Transversal | Moyenne | 🟡 en cours |
| 1 | Socle de gouvernance et de sécurité | M01, M02, M17 | Élevée | 🟡 en cours |
| 2 | Années scolaires et organisation pédagogique | M03, M04 | Moyenne | 🟡 en cours (tables et modèles) |
| 3 | Élèves, parents et enseignants | M05, M06, M07, M01 | Élevée | 🟡 en cours (tables et modèles) |
| 4 | Examens | M08 | Moyenne | 🟡 en cours (back fait, écrans à brancher) |
| 5 | Saisie et validation des notes | M09, M17 | Élevée | 🟡 en cours (back fait, écrans à brancher) |
| 6 | Moteur de calcul des résultats | M10 | **Très élevée** | 🟡 en cours (back fait, écrans à brancher) |
| 7 | Délibérations et progression | M11, M05 | Moyenne | 🟡 en cours (back fait, écrans à brancher) |
| 8 | Bulletins et documents | M12 | Élevée | 🟡 en cours (back et éditeur du bulletin faits, autres écrans à brancher) |
| 9 | Publication, consultation et notifications | M13, M14, M06, M17 | Élevée | 🟡 en cours (back fait, écrans à brancher) |
| 10 | Pilotage, archives et continuité | M15, M16, M18, M03 | Élevée | 🟡 en cours (back fait, écrans à brancher) |
| 11 | Recette globale et mise en service | Tous | Moyenne | ⚪ à faire |
| 12 | Évolutions v1.1 (Should have) | — | Moyenne | ⚪ à faire |

### Front et back

| Partie | Où on en est |
|---|---|
| Front | Écrans des quatre espaces codés avec des données de démo ; à faire valider par le proviseur |
| Back, lot 1 | Connexion, journal des connexions, accès aux espaces, droits par page, gestion des comptes, profils et délégations (back), configuration (back), consultation des journaux (back) faits ; reste le branchement et les écrans des journaux |
| Back, lot 2 | Tables et modèles faits (années, périodes, niveaux, séries, classes, matières, coefficients) et opérations faites (création, trimestres, activation, reprise, classes, matières, coefficients de l'année) ; reste le branchement des écrans |
| Back, lot 3 | Tables et modèles faits (élèves, parents, enseignants, inscriptions, affectations) et opérations faites (dossiers, doublons, inscriptions, changements de classe, départs, associations, comptes, remplacements) ; reste le branchement des écrans |
| Back, lot 4 | Tables, modèles et opérations faits (types, examens, sessions, épreuves, participants, présences, rattrapages, duplication) ; reste le branchement des écrans |
| Back, lot 5 | Tables, modèles et opérations faits (saisie, contrôle, validation, verrouillage, correction, anomalies, appréciations) ; reste le branchement des écrans |
| Back, lot 6 | Moteur, tables, modèles et opérations faits (calcul par examen, trimestre et année, validation, recalcul, classements) ; restent le branchement des écrans et la validation des règles par le proviseur |
| Back, lot 7 | Tables, modèles et opérations faits (décisions, règles et parcours configurables, propositions, délibérations, inscriptions suivantes) ; restent le branchement des écrans et la saisie des règles par l'école |
| Back, lot 8 | Bulletins, relevés versionnés, listes, exports PDF et Excel faits ; éditeur du bulletin branché ; reste le branchement des autres écrans |
| Back, lot 9 | Tables, modèles et opérations faits (contrôle, publication, suspension, retrait, correction, consultation par les familles, notifications internes) ; reste le branchement des écrans |
| Back, lot 10 | Tables, modèles et opérations faits (tableau de bord, statistiques, clôture, archives, sauvegardes, restauration) ; reste le branchement des écrans et un essai complet sur la recette |

Statuts : ⚪ à faire · 🟡 en cours · 🔵 en recette · 🟢 validé (PV signé)

## Jalons

- [ ] **J0** Cadrage validé — fin lot 0 : architecture, modèle de données et planning validés
- [ ] **J1** Établissement configurable — fin lot 2 : une année scolaire et sa structure pédagogique existent
- [ ] **J2** Année scolaire prête — fin lot 3 : élèves inscrits, parents associés, enseignants affectés
- [ ] **J3** Premier examen calculé — fin lot 6 : notes saisies, validées, résultats calculés
- [ ] **J4** Premiers résultats publiés — fin lot 9 : bulletins générés, publiés et consultés
- [ ] **J5** Version 1.0 complète — fin lot 10 : toutes les exigences Must have livrées
- [ ] **J6** Mise en production — fin lot 11 : recette globale prononcée par le proviseur

## Indicateurs (PD-001 § 8.3)

| Indicateur | Valeur |
|---|---|
| Exigences Must have livrées et validées | 1 / 94 |
| Exigences Should have livrées | 0 / 20 |
| Scénarios REC conformes | 0 / 26 |
| Scénarios AUT conformes | 15 / 15 |
| Anomalies ouvertes (bloquante / majeure / mineure) | 0 / 0 / 1 |

---

## Lot 0 — Cadrage et socle technique 🟡

Prérequis : documents 01 à 05 validés · Jalon : **J0**

**Activités**
- [/] Arbitrer les points à préciser qui conditionnent les premiers lots (voir « Points à préciser » plus bas)
- [ ] Définir l'équipe de réalisation, les rôles et le rythme de travail
- [x] Choisir l'architecture et les technologies — Laravel 13, Livewire 4, Spatie Permission, Tailwind 4 (`docs/decisions/0001` à `0006`)
- [x] Concevoir le modèle de données initial — document 09 du Drive, lots 1 à 3 (`docs/decisions/0008`)
- [x] Définir la liste définitive des permissions techniques à partir de MP-001 — 141 permissions (`MatricePermissions`)
- [x] Réaliser les maquettes des principaux écrans — canevas Claude Design (plus de 80 écrans)
- [/] Mettre en place les environnements, l'intégration continue et les tests automatisés — tests en place ; CI et environnement de recette à faire
- [ ] Estimer la durée de chaque lot

**Livrables**
- [x] Dossier d'architecture technique (`docs/architecture.md`, `docs/decisions/`)
- [x] Modèle de données initial — migrations et modèles des lots 1 à 3
- [x] Liste des permissions techniques
- [/] Maquettes des espaces administration, enseignant, élève et parent — faites, à faire valider
- [ ] Environnements opérationnels (recette)
- [ ] Planning détaillé avec durées estimées

**Critères de validation**
- [/] Les choix techniques sont documentés et validés — documentés
- [/] Le modèle de données sépare dossier permanent et inscription annuelle (fait), et historise les configurations d'examens (fait, décision 0010)
- [ ] Les maquettes sont validées par le proviseur ou son représentant
- [ ] Un déploiement de test sur l'environnement de recette fonctionne

**Socle déjà posé (hors liste PD-001)**
- [x] Règles de développement, mémoire projet (`CLAUDE.md`, [[regles]], [[ETAT]])
- [x] Tokens de design et `DESIGN.md` d'après le canevas
- [x] Laravel Boost (MCP et consignes pour les agents)
- [x] Gabarits d'interface : `layouts/app` → `espace` → administration / enseignant, `acces` ; menus centralisés (`App\Support\Navigation`) ; choix de l'espace sur `/` (DESIGN.md § 6)
- [x] Contrôles de formulaire maison : sélecteur, date-heure, case, radio (`docs/decisions/0007`)
- [/] Audit UX du 02/01 : panneaux, clavier, retours de fiche, commandes mobiles. Tests Livewire et `node --test tests/Unit/Support/interactions.test.js` ; contrôle visuel après compilation et essai sur téléphone à faire.
- [x] Composants partagés : champ, erreur, tableau, recherche, date, message de réussite, pages d'erreur ; messages en français (`lang/fr`)
- [x] Tests des écrans : ouverture de toutes les pages et onglets, pages d'erreur, saisie, association, publication, délibération
- [/] Maquettes codées et reliées aux données réelles — validation des parcours à poursuivre
    - Accès : choix de l'espace, connexion, mot de passe oublié, lien envoyé, nouveau mot de passe, lien expiré, compte désactivé, accès refusé
    - Administration : accueil (proviseur et délégué), statistiques, examens, notes, rattrapages, correction, délibérations, documents, publications, élèves et parents, enseignants, organisation, années, accès, configuration, archives et audit
    - Enseignant : mes classes, saisie, appréciations
    - Élève : accueil, résultats, bulletin, historique, notifications
    - Parent : enfants, résultats, documents, notifications

> [!note] Écran codé ≠ exigence livrée
> Les exigences F-… des lots 1 à 10 restent à faire : les écrans existent, les tables et modèles des lots 1 à 3 aussi, mais les Actions, l'audit et les tests REC et AUT n'arrivent que lot par lot (back des lots 1 à 4 fait, écrans à brancher).

---

## Lot 1 — Socle de gouvernance et de sécurité

Modules : M01, M02, M17 · Prérequis : lot 0 validé

**Exigences**
- [/] F-ADM-001 Initialisation de la plateforme — premier proviseur créé par `php artisan plateforme:creer-proviseur` ; identité de l'établissement : back fait (`ModifierIdentite`) ; reste à brancher l'écran
- [x] F-ADM-002 Comptes — création, consultation, modification, activation, désactivation, suspension, réinitialisation, mot de passe provisoire et oublié, avec audit (`ComptesTest`, `MotDePasseTest`) ; comptes élève et parent au lot 3 (F-ADM-005)
- [/] F-ADM-003 Profils administratifs — back fait et testé (`ProfilsTest`) : créer, dupliquer, modifier, préparer puis appliquer les droits, désactiver, attribuer, retirer ; six modèles sans droits (D10) ; reste à brancher les écrans
- [/] F-ADM-004 Permissions — contrôle des pages, des actions et des périmètres fait (décision 0009) ; permissions complémentaires et délégations : back fait et testé (`PermissionsEtDelegationsTest`) ; reste à brancher les écrans
- [/] F-CFG-001 Identité de l'établissement — back fait et testé (`ConfigurationTest`) : nom, coordonnées, couleurs, logo ; reste à brancher l'écran
- [/] F-CFG-002 Configuration pédagogique — back fait et testé : cycles, niveaux, séries, filières, classes, matières, séries par niveau ; reste à brancher l'écran
- [/] F-CFG-003 Règles de notation — back fait et testé : barèmes, base commune, absences, dispenses, versions validées ; reste à brancher l'écran
- [/] F-CFG-004 Paramètres de calcul — back fait et testé : moyennes, arrondi ou troncature, départage, ex æquo, versions validées ; coefficients par matière au lot 2, par évaluation au lot 4 ; reste à brancher l'écran
- [/] F-AUD-001 Journal des connexions — écrit (réussite, échec, blocage, déconnexion, réinitialisation) ; consultation : back fait et testé (`ConsultationJournalTest`) ; reste à brancher l'écran
- [/] F-AUD-003 Journal des modifications — écrit par chaque opération du lot 1 ; consultation : back fait et testé ; reste à brancher l'écran
- [/] F-AUD-006 Journal des permissions — écrit par chaque opération sur les profils, permissions et délégations ; lecture réservée à sa propre permission ; reste à brancher l'écran

**Règles** : RB-ADM-001 à 007, RB-CFG-001 à 005, RB-AUD-001 à 004, SEC-001 à 008

**Livrables**
- [ ] Espace d'administration générale
- [/] Service d'autorisation centralisé (`app/Support/Autorisation`, décisions 0004 et 0009) — `Autorisation::peut()`, pages, actions, périmètres et délégations faits ; restent les Policies par modèle, avec les vraies données
- [/] Journal d'audit et sa protection — écriture par chaque opération du lot 1, consultation par droits, lecture seule même pour une requête en masse ; reste à brancher l'écran
- [ ] Écrans de configuration de l'établissement

**Scénarios**
- [/] REC-001 Création d'un établissement — conforme côté back (`ConfigurationTest`) ; à rejouer depuis l'écran
- [/] REC-002 Création d'un profil administratif — conforme côté back (`ProfilsTest`) ; à rejouer depuis l'écran
- [x] AUT-009 Un administrateur délégué ne peut pas créer un autre administrateur — `PagesEtActionsTest`, avec la vraie création de compte
- [x] AUT-010 Un utilisateur désactivé ne peut plus effectuer d'opération — `Aut010CompteDesactiveTest`
- [x] AUT-011 Une permission ne peut pas être modifiée sans délégation — `PermissionsEtDelegationsTest`, avec le vrai enregistrement
- [ ] Les opérations administratives apparaissent dans le journal d'audit

---

## Lot 2 — Années scolaires et organisation pédagogique

Modules : M03, M04 · Prérequis : lot 1 validé · Jalon : **J1**

**Exigences**
- [/] F-ANN-001 Création d'une année scolaire — back fait et testé (`AnneesScolairesTest`) ; les « informations administratives » ne sont pas dans le modèle ; reste à brancher l'écran
- [/] F-ANN-002 Reprise de configuration — back fait et testé (`AnneesScolairesTest`) : classes, matières et coefficients au choix ; un examen se reprend avec `DupliquerExamen` ; affectations pas encore reprises ; reste à brancher l'écran
- [/] F-ANN-003 Activation — écran branché, périodes avant activation et correction sans perdre la saisie (`AnneesScolairesTest`, `ListeAnneesTest`)
- [/] F-ANN-004 Consultation des années antérieures — back fait et testé (`Aut015AncienneAnneeTest`) ; reste à brancher l'écran
- [/] F-PED-001 Niveaux — catalogue : back fait (F-CFG-002)
- [/] F-PED-002 Séries et filières — catalogue : back fait (F-CFG-002)
- [/] F-PED-003 Classes — catalogue (F-CFG-002) et ouverture par année ; assistant de création du premier niveau (`OrganisationAnnuelleTest`, `PanneauxTest`)
- [/] F-PED-004 Matières — catalogue : back fait (F-CFG-002) ; enseignement par année : back fait (`OrganisationAnnuelleTest`) ; reste à brancher l'écran
- [/] F-PED-005 Coefficients — back fait et testé : par classe, série ou niveau, changements datés ; par examen (`ConfigurerMatiere`) et poids par épreuve ; reste à brancher l'écran

**Règles** : RB-ANN-001 à 004, RB-ANN-007, RB-PED-001 à 004

**Livrables**
- [/] Cycle de vie des années scolaires (hors clôture) — back fait ; reste à brancher l'écran
- [/] Catalogue des matières et gestion des coefficients — back fait ; reste à brancher l'écran
- [/] Niveaux, séries, filières et classes — back fait ; reste à brancher l'écran

**Scénarios**
- [/] REC-003 Création d'une année scolaire — conforme côté back (`Rec003CreationAnneeTest`) ; à rejouer depuis l'écran
- [/] REC-004 Reprise d'une configuration, nouvelle configuration indépendante — conforme côté back (`Rec004RepriseConfigurationTest`) ; à rejouer depuis l'écran
- [x] AUT-015 Consultation d'une ancienne année sans droit de modification automatique (`Aut015AncienneAnneeTest`)
- [x] Une modification de coefficient ne modifie pas les années antérieures (`Rec004RepriseConfigurationTest`)

---

## Lot 3 — Élèves, parents et enseignants

Modules : M05, M06, M07, M01 · Prérequis : lot 2 validé · Jalon : **J2**

**Exigences**
- [/] F-ELE-001 Dossier permanent — matricule automatique, liste paginée et retour de fiche avec filtres (`ElevesTest`, `RetourListeTest`)
- [/] F-ELE-002 Détection des doublons — back fait et testé ; la fusion de deux dossiers n'est pas faite ; reste à brancher l'écran
- [/] F-ELE-003 Inscription annuelle — back fait et testé ; passage et redoublement au lot 7 ; reste à brancher l'écran
- [/] F-ELE-006 Changement de classe — back fait et testé : direct ou sur demande ; reste à brancher l'écran
- [/] F-ELE-007 Admission en cours d'année — back fait et testé, résultats d'un autre établissement compris ; reste à brancher l'écran
- [/] F-ELE-008 Départ — back fait et testé ; documents joints pas encore prévus ; reste à brancher l'écran
- [/] F-ELE-010 Consultation du parcours — back fait et testé (`ParcoursEleve`) ; résultats et décisions avec leurs lots ; reste à brancher l'écran
- [/] F-PAR-001 Dossiers parents — back fait et testé (`ParentsEtComptesTest`) ; reste à brancher l'écran
- [/] F-PAR-002 Association parent-élève — back fait et testé ; reste à brancher l'écran
- [/] F-PAR-003 Comptes parents — back fait et testé ; reste à brancher l'écran
- [/] F-PAR-004 Suivi de plusieurs enfants — back fait et testé ; reste à brancher l'écran
- [/] F-ENS-001 Dossiers enseignants — création en panneau, annulation du brouillon (`EnseignantsTest`, `PanneauxTest`)
- [/] F-ENS-002 Affectations — back fait et testé ; reste à brancher l'écran
- [/] F-ENS-004 Remplacements — back fait et testé ; reste à brancher l'écran
- [/] F-ENS-005 Contrôle des accès pédagogiques — back fait et testé (`Aut001ClasseNonAffecteeTest`) ; reste à brancher l'écran
- [/] F-ADM-005 Comptes élèves et parents — back fait et testé (`OuvrirCompte`) ; reste à brancher l'écran

**Règles** : RB-ELE-001 à 004, RB-ELE-007 à 009, RB-PAR-001 à 005, RB-ENS-001 à 006

**Livrables**
- [/] Dossiers élèves et inscriptions annuelles — back fait ; reste à brancher l'écran
- [/] Parents et associations — back fait ; reste à brancher l'écran
- [/] Enseignants et affectations par classe et matière — back fait ; reste à brancher l'écran
- [/] Provisionnement des comptes élèves et parents — back fait ; reste à brancher l'écran

**Scénarios**
- [/] REC-005 Création d'un élève — conforme côté back (`Rec005A007DossierEleveTest`) ; à rejouer depuis l'écran
- [/] REC-006 Inscription annuelle liée à l'année et à la classe — conforme côté back (`Rec005A007DossierEleveTest`) ; à rejouer depuis l'écran
- [/] REC-007 Changement de classe avec historique préservé — conforme côté back (`Rec005A007DossierEleveTest`) ; à rejouer depuis l'écran
- [/] REC-009 Remplacement d'un enseignant, ancienne affectation conservée — conforme côté back (`Rec009RemplacementEnseignantTest`) ; à rejouer depuis l'écran
- [x] AUT-001 Un enseignant ne peut pas consulter une classe non affectée (`Aut001ClasseNonAffecteeTest`)

---

## Lot 4 — Examens

Module : M08 · Prérequis : lot 3 validé

**Exigences**
- [/] F-EXA-001 Types d'examens — back fait et testé (`ExamensTest`) ; reste à brancher l'écran
- [/] F-EXA-002 Création — back fait et testé ; reste à brancher l'écran
- [/] F-EXA-003 Sessions et épreuves — back fait et testé ; reste à brancher l'écran
- [/] F-EXA-004 Participants — back fait et testé ; reste à brancher l'écran
- [/] F-EXA-005 Rattrapages — back fait et testé, note retenue comprise ; reste à brancher l'écran
- [/] F-EXA-006 Configuration historique — back fait et testé ; reste à brancher l'écran
- [/] F-EXA-007 Absences — back fait et testé, effet sur les calculs compris ; reste à brancher l'écran

**Règles** : RB-EXA-001 à 008, RB-PED-005

**Livrables**
- [/] Catalogue des types et modèles d'examens — back fait ; reste à brancher l'écran
- [/] Création et configuration des examens — back fait ; reste à brancher l'écran
- [/] Sessions, épreuves et participants — back fait ; reste à brancher l'écran
- [/] Rattrapages et absences — back fait ; reste à brancher l'écran

**Scénarios**
- [/] REC-010 Création d'un examen correctement configuré — conforme côté back (`Rec010CreationExamenTest`) ; à rejouer depuis l'écran
- [/] REC-011 Examen multisessions, sessions et épreuves indépendantes — conforme côté back (`Rec011ExamenMultisessionsTest`) ; à rejouer depuis l'écran
- [x] Une modification de la configuration générale ne modifie pas un examen déjà configuré (`Rec010CreationExamenTest`)

---

## Lot 5 — Saisie et validation des notes

Modules : M09, M17 · Prérequis : lot 4 validé

**Exigences**
- [/] F-NOT-001 Saisie — feuille par élève sur petit écran, commandes persistantes, confirmation de soumission (`SaisirNotesTest`)
- [/] F-NOT-002 Validation des valeurs — liens vers les champs invalides et disparition des erreurs après correction, test sur 40 élèves (`SaisirNotesTest`)
- [/] F-NOT-003 Notes manquantes — back fait et testé ; reste à brancher l'écran
- [/] F-NOT-004 Situations particulières — back fait et testé ; reste à brancher l'écran
- [/] F-NOT-005 Appréciations — back fait et testé ; reste à brancher l'écran
- [/] F-NOT-006 Contrôle administratif — back fait et testé ; reste à brancher l'écran
- [/] F-NOT-007 Validation et verrouillage — back fait et testé ; reste à brancher l'écran
- [/] F-NOT-008 Correction exceptionnelle — back fait et testé ; reste à brancher l'écran
- [/] F-AUD-004 Journal des notes — back fait et testé ; reste à brancher l'écran

**Règles** : RB-NOT-001 à 013, SEC-004, SEC-005

**Livrables**
- [/] Espace enseignant de saisie des notes — back fait ; reste à brancher l'écran
- [/] Contrôles automatiques et liste des anomalies — back fait ; reste à brancher l'écran
- [/] Écrans de contrôle, validation et verrouillage — back fait ; reste à brancher les écrans
- [/] Procédure de correction exceptionnelle tracée — back fait ; reste à brancher l'écran

**Scénarios**
- [/] REC-012 Saisie de notes avec contrôle des valeurs — conforme côté back (`Rec012A014SaisieNotesTest`) ; à rejouer depuis l'écran
- [/] REC-013 Note manquante identifiée comme anomalie — conforme côté back (`Rec012A014SaisieNotesTest`) ; à rejouer depuis l'écran
- [/] REC-014 Absence à une épreuve, statut particulier conservé — conforme côté back (`Rec012A014SaisieNotesTest`) ; à rejouer depuis l'écran
- [x] AUT-002 Un enseignant peut saisir une note dans sa matière affectée (`Aut002A013NotesTest`)
- [x] AUT-007 Un secrétaire ne peut pas modifier une note sans permission (`Aut002A013NotesTest`)
- [x] AUT-008 Un censeur peut valider dans son périmètre avec permission déléguée (`Aut002A013NotesTest`)
- [x] AUT-013 Un enseignant dont l'affectation est terminée ne peut plus saisir (`Aut002A013NotesTest`)

---

## Lot 6 — Moteur de calcul des résultats ⚠️

Module : M10 · Prérequis : lot 5 validé, **règles de calcul arrêtées** · Jalon : **J3**

> [!warning] Lot le plus sensible de la v1.0
> Une erreur de calcul touche directement bulletins et décisions. Le jeu de cas de référence doit couvrir les deux méthodes de moyenne générale, les coefficients, les absences, les arrondis et les ex æquo.

**Exigences**
- [/] F-CAL-001 Conversion des notes — back fait et testé ; reste à brancher l'écran
- [/] F-CAL-002 Moyennes par matière — back fait et testé ; reste à brancher l'écran
- [/] F-CAL-003 Moyennes générales — back fait et testé ; reste à brancher l'écran
- [/] F-CAL-004 Absences et statuts particuliers — back fait et testé ; reste à brancher l'écran
- [/] F-CAL-005 Arrondi et troncature — back fait et testé ; reste à brancher l'écran
- [/] F-CAL-006 Classements — back fait et testé ; reste à brancher l'écran
- [/] F-CAL-007 Ex æquo — back fait et testé ; reste à brancher l'écran
- [/] F-CAL-008 Consolidation périodique et annuelle — back fait et testé ; reste à brancher l'écran

**Règles** : RB-CAL-001 à 015, RB-NOT-002, RB-NOT-003

**Livrables**
- [x] Moteur de calcul autonome et testé séparément (`app/Calcul`)
- [/] Jeu de cas de calcul de référence (`CasDeReferenceTest`, décision 0012 § 3) ; reste à faire valider par l'établissement
- [ ] Écrans de consultation des résultats calculés
- [x] Conservation des paramètres utilisés avec chaque résultat

**Scénarios**
- [/] REC-015 Calcul d'une moyenne selon la méthode configurée — conforme côté back (`Rec015A017ResultatsTest`) ; à rejouer depuis l'écran
- [/] REC-016 Rattrapage avec tentatives conservées — conforme côté back (`Rec015A017ResultatsTest`) ; à rejouer depuis l'écran
- [/] REC-017 Classement conforme aux règles — conforme côté back (`Rec015A017ResultatsTest`) ; à rejouer depuis l'écran
- [ ] Résultats du jeu de cas de référence identiques aux calculs attendus

---

## Lot 7 — Délibérations et progression

Modules : M11, M05 · Prérequis : lot 6 validé, **règles de progression arrêtées**

**Exigences**
- [/] F-DEL-001 Préparation — back fait et testé (`ProgressionTest`) ; reste à brancher l'écran
- [/] F-DEL-002 Proposition automatique de décisions — back fait et testé (`ProgressionTest`) ; reste à brancher l'écran
- [/] F-DEL-003 Délibération directe — back fait et testé (`ProgressionTest`) ; reste à brancher l'écran
- [/] F-DEL-005 Validation des décisions — back fait et testé (`ProgressionTest`) ; reste à brancher l'écran
- [/] F-DEL-006 Progression scolaire — back fait et testé (`ProgressionTest`) ; reste à brancher l'écran
- [/] F-ELE-004 Promotions — back fait et testé (`ProgressionTest`) ; reste à brancher l'écran
- [/] F-ELE-005 Redoublements — back fait et testé (`ProgressionTest`) ; reste à brancher l'écran

**Règles** : RB-DEL-001 à 008, RB-ELE-005, RB-ELE-006, RB-ANN-004

**Livrables**
- [/] Dossiers de délibération (back)
- [/] Propositions automatiques de décisions (back)
- [ ] Écrans de décision et de validation par le proviseur
- [/] Préparation des inscriptions de l'année suivante (back)

**Scénarios**
- [/] REC-008 Promotion validée et nouvelle inscription préparée — conforme côté back (`Rec008A018ProgressionTest`) ; à rejouer depuis l'écran
- [/] REC-018 Décisions historisées — conforme côté back (`Rec008A018ProgressionTest`) ; à rejouer depuis l'écran
- [x] Une proposition automatique n'est jamais appliquée sans validation humaine habilitée

---

## Lot 8 — Bulletins et documents

Module : M12 · Prérequis : lot 6 (relevés), lot 7 (bulletins) · Peut démarrer en parallèle du lot 7 pour F-DOC-002/003

**Exigences**
- [/] F-DOC-001 Génération des bulletins — back et éditeur du modèle faits et testés ; reste à brancher l'écran de génération
- [/] F-DOC-002 Relevés de notes — back fait et testé ; reste à brancher l'écran
- [/] F-DOC-003 Listes pédagogiques — back fait et testé ; reste à brancher l'écran
- [/] F-DOC-005 Exportation — PDF et Excel, back fait et testé ; reste à brancher l'écran

**Règles** : RB-DOC-001 à 007, SEC-010

**Livrables**
- [/] Bulletin conforme au modèle retenu par l'établissement — d'après le modèle 2020-2021, à confirmer (D33)
- [/] Relevés individuels, listes de classe et classements
- [/] Exports PDF et Excel

**Scénarios**
- [/] REC-019 Bulletin conforme au modèle — conforme côté back
- [x] AUT-012 Un export hors périmètre est refusé
- [/] Un document généré correspond exactement aux résultats validés — vrai pour les relevés et les bulletins

---

## Lot 9 — Publication, consultation et notifications

Modules : M13, M14, M06, M17 · Prérequis : lots 7 et 8 validés · Jalon : **J4**

**Exigences**
- [/] F-PUB-001 Préparation — back fait et testé ; reste à brancher l'écran
- [/] F-PUB-002 Contrôle préalable — back fait et testé ; reste à brancher l'écran
- [/] F-PUB-003 Publication immédiate — back fait et testé ; reste à brancher l'écran
- [/] F-PUB-005 Gestion du périmètre — back fait et testé ; reste à brancher l'écran
- [/] F-PUB-007 Historique des publications — back fait et testé ; reste à brancher l'écran
- [/] F-COM-001 Notifications internes — back fait et testé ; reste à brancher l'écran
- [/] F-COM-004 Gestion des déclencheurs — back fait et testé ; reste à brancher l'écran
- [/] F-AUD-005 Journal des validations et publications — back fait et testé ; reste à brancher l'écran
- [/] Espaces élève et parent (consultation) — bilan et document avant le détail des matières (`PagesTest`), publications et choix d’enfant adaptés au téléphone

**Règles** : RB-PUB-001 à 004, RB-PUB-007 à 009, RB-COM-001 à 004, RB-COM-006, RB-ADM-006

**Livrables**
- [/] Préparation et publication des résultats
- [/] Espace élève et espace parent
- [/] Notifications internes
- [/] Correction après publication avec gestion des versions

**Scénarios**
- [/] REC-020 Seuls les résultats autorisés sont diffusés — conforme côté back
- [/] REC-021 Un élève ne voit que ses propres résultats — conforme côté back
- [/] REC-022 Un parent ne voit que les enfants associés — conforme côté back
- [/] REC-023 Correction après publication, historique et versions conservés — conforme côté back
- [x] AUT-003 Un enseignant ne peut pas publier de résultats
- [x] AUT-004 Un parent accède à ses enfants associés
- [x] AUT-005 Un parent n'accède à aucun autre élève
- [x] AUT-006 Un élève ne peut pas consulter le bulletin d'un autre élève — testé avec le relevé et le bulletin publiés

---

## Lot 10 — Pilotage, archives et continuité

Modules : M15, M16, M18, M03 · Prérequis : lot 9 validé, **durées de conservation arrêtées** · Jalon : **J5**

**Exigences**
- [/] F-STA-001 Tableau de bord administratif — back fait et testé ; reste à brancher l'écran
- [/] F-STA-002 Statistiques des résultats — back fait et testé ; reste à brancher l'écran
- [/] F-ARC-001 Archivage par année — back fait et testé ; reste à brancher l'écran
- [/] F-ARC-002 Conservation des examens — back fait et testé ; reste à brancher l'écran
- [/] F-ARC-003 Conservation des résultats — back fait et testé ; reste à brancher l'écran
- [/] F-ARC-004 Conservation des bulletins — fait pour les relevés, les bulletins et leurs versions
- [/] F-ARC-005 Consultation des archives — back fait et testé ; reste à brancher l'écran
- [/] F-ARC-006 Protection des archives — back fait et testé ; reste à brancher l'écran
- [/] F-SAU-001 Sauvegardes automatiques — back fait et testé ; reste à brancher l'écran
- [/] F-SAU-002 Sauvegardes critiques — back fait et testé ; reste à brancher l'écran
- [/] F-SAU-003 Versions — back fait et testé ; reste à brancher l'écran
- [/] F-SAU-004 Vérification d'intégrité — back fait et testé ; reste à brancher l'écran
- [/] F-SAU-005 Restauration contrôlée — back fait et testé ; reste à brancher l'écran
- [/] F-SAU-006 Stockage séparé — prêt côté back ; il manque un vrai deuxième emplacement (D6)
- [/] F-ANN-005 Clôture d'une année scolaire — back fait et testé ; reste à brancher l'écran

**Règles** : RB-STA-001 à 005, RB-ARC-001 à 006, RB-SAU-001 à 006, RB-ANN-005

**Livrables**
- [/] Tableau de bord de la direction
- [/] Consultation des archives selon les permissions
- [/] Dispositif de sauvegarde et procédure de restauration documentée (`docs/restauration.md`)
- [/] Procédure de clôture de l'année scolaire

**Scénarios**
- [/] REC-024 Données historiques accessibles selon les permissions — conforme côté back
- [/] REC-025 Opérations sensibles traçables sur tous les modules — conforme côté back
- [/] REC-026 Restauration selon la procédure autorisée — conforme côté back
- [x] AUT-014 Un administrateur délégué ne peut pas restaurer une sauvegarde sans autorisation
- [ ] Restauration complète testée sur l'environnement de recette

---

## Lot 11 — Recette globale et mise en service

Prérequis : lots 1 à 10 validés · Jalon : **J6**

**Activités**
- [ ] Rejouer REC-001 à REC-026 et AUT-001 à AUT-015
- [ ] Cycle complet sur données représentatives (année → examen → notes → calcul → délibération → bulletin → publication → archivage)
- [ ] Vérifier performances et disponibilité
- [ ] Reprise des données existantes (si retenue)
- [ ] Formation des utilisateurs par profil
- [ ] Déploiement en production et sauvegarde initiale

**Livrables**
- [ ] Procès-verbal de recette globale
- [ ] Guides utilisateurs : proviseur, administrateur délégué, enseignant, élève, parent
- [ ] Guide d'exploitation (sauvegarde et restauration)
- [ ] Plateforme en production

---

## Lot 12 — Évolutions v1.1 (Should have)

Prérequis : v1.0 en production. Ordre fixé après la mise en service (candidats prioritaires : email/SMS, publication programmée, conseil de classe).

- [/] F-CFG-005 — éditeur du modèle de bulletin fait au lot 8 (décision 0017)
- [ ] F-CFG-006
- [ ] F-ANN-006 Réouverture exceptionnelle
- [ ] F-PED-006
- [ ] F-ELE-009
- [ ] F-ENS-003
- [ ] F-DEL-004 Conseil de classe
- [ ] F-DOC-004 Procès-verbaux
- [ ] F-DOC-006 Modèles
- [ ] F-PUB-004 Publication programmée
- [/] F-PUB-006 — back fait au lot 9 (décision 0015)
- [ ] F-COM-002 Email
- [ ] F-COM-003 SMS
- [ ] F-COM-005
- [ ] F-STA-003
- [ ] F-STA-004
- [ ] F-STA-005
- [ ] F-STA-006
- [ ] F-AUD-002
- [/] F-AUD-007 — filtres par auteur, module, ressource, résultat et dates déjà faits côté back

---

## Points à préciser avec l'établissement (PD-001 § 10)

À trancher avant le lot indiqué. Les choix techniques internes (bibliothèques, hébergement…) sont suivis dans [[ETAT]].

- [ ] Composition de l'équipe, technologies et calendrier — *lot 0* (technologies : ✅ fait)
- [ ] Critères de performance et de disponibilité — *lot 0*
- [x] Mono-établissement ou multisite — *lot 0* → un seul établissement, migrable (décision 0003)
- [ ] Liste définitive des permissions techniques et incompatibilités — *lot 1*
- [ ] Profils administratifs réellement utilisés et règles de délégation — *lot 1*
- [ ] Récupération des comptes et authentification renforcée — *lot 1*
- [ ] Modalités d'association parents ↔ élèves — *lot 3*
- [ ] Importation des données et résultats antérieurs — *lot 3*
- [ ] Convocations, salles, épreuves pratiques et orales, rattrapages — *lot 4*
- [ ] Matières non évaluées, dispenses et notes éliminatoires — *lot 5*
- [ ] Moyennes trimestrielles, semestrielles, annuelles et pondérations — *lot 6*
- [ ] Règles de classement et critères de départage — *lot 6*
- [/] Seuils de passage, redoublement, passage conditionnel — *lot 7* → configurables (décision 0013) ; valeurs à saisir par l'école
- [ ] Conseils de classe : composition, votes, PV, recours — *lot 7 ou 12*
- [/] Modèle exact du bulletin, mentions, signatures, numérotation — *lot 8* → configurable (décision 0017) ; seuils à saisir par l'école
- [ ] Politique de notification — *lot 9*
- [ ] Durées de conservation des données et des journaux — *lot 10*
- [ ] Procédure de restauration après incident et responsabilités — *lot 10*

## Anomalies

| # | Lot | Gravité | Description | Statut |
|---|---|---|---|---|
| 1 | 0 | Majeure | `/administration/eleves/parents/{parent}/enfants` renvoie une erreur 500 : `AssocierEnfants` cherche la vue `associer-enfants`, le fichier s'appelle `associer-enfant.blade.php` | Corrigée le 22/12, avec test |
| 2 | 0 | Mineure | Quatre écrans sans lien pour y arriver : `annees.promotions`, `notes.correction`, `notes.rattrapages`, `publication.correction` | Ouverte |
| 3 | 0 | Majeure | « Valider les notes » n'ouvrait pas la confirmation (zone Alpine fermée trop tôt) | Corrigée le 22/12, avec test |
| 4 | 0 | Majeure | Une note hors barème (99/20) pouvait être soumise ; rien n'était envoyé au départ du champ (F-NOT-002) | Corrigée le 22/12, avec test |
| 5 | 0 | Majeure | Associer un enfant prenait le premier nom ressemblant : risque de montrer un autre élève au parent (SEC-003) | Corrigée le 22/12, avec test |
| 6 | 0 | Mineure | Publication programmée sans date : message caché derrière la confirmation | Corrigée le 22/12, avec test |
| 7 | 0 | Mineure | Délibération : motif annoncé obligatoire, mais ni saisissable ni vérifié. Champ ajouté, à faire valider (non maquetté) | Corrigée le 22/12, avec test |
| 8 | 1 | Mineure | `auth/verifiez-email.blade.php` (PR n° 10) n'est affiché par aucune route, ses liens visent `connexion.php` et `mot-de-passe-oublie.php` (erreur 404), et il n'utilise ni gabarit ni composants | Corrigée le 24/12 : écran retiré |
| 9 | 9 | Majeure | Une moyenne annuelle restait publiable après la correction d'une note d'un trimestre (RB-PUB-001) | Corrigée le 24/12, avec test |
| 10 | 6 | Majeure | Une note manquante dans une matière de coefficient 0 bloquait la moyenne générale (décision 0017) | Corrigée le 24/12, avec test |
| 11 | 9 | Majeure | Accepter une ancienne demande de correction écrasait une note corrigée depuis (RB-NOT-011) | Corrigée le 24/12, avec test |
| 12 | 9 | Majeure | Une note publiée pendant sa correction pouvait changer sans demande (RB-PUB-007) | Corrigée le 24/12, avec test |
| 13 | 4 | Majeure | La copie d'un examen reprenait la nature de son type, pas la sienne | Corrigée le 24/12, avec test |
| 14 | 8 | Mineure | Un seuil de mention à moitié saisi faisait tomber l'aperçu du bulletin | Corrigée le 24/12, avec test |
| 15 | 9 | Mineure | Publier et générer des relevés en même temps pouvait donner une erreur 500 | Corrigée le 24/12, avec test (MariaDB) |
| 16 | 10 | Majeure | Une copie de sauvegarde gardée ailleurs était refusée si son original avait été retiré | Corrigée le 24/12, avec test |
| 17 | 10 | Mineure | Une activation d'année ou une délibération refusée créait quand même une sauvegarde | Corrigée le 24/12, avec test |
| 18 | 6 | Mineure | La nature des examens rendait dépassés tous les résultats calculés avant elle ; seuls les devoirs sont encore à recalculer | Corrigée le 24/12, avec test |
| 19 | 7 | Mineure | Anciens dossiers `Progression` restés à côté de `Deliberations`, sans aucun usage | Corrigée le 24/12 : retirés |
