# État du projet

> Mémoire de travail du projet. À relire au début de chaque session, à mettre à jour à la fin.
> Dernière mise à jour : 2 janvier 2027.

## Où on en est

**2 janvier 2027 — Interface.** Les parcours utilisent les modèles réels (voir `docs/api.md` pour le détail). La recette des écrans reste à distinguer du branchement des données. L’audit UX porte sur la continuité du travail sur petit écran et au clavier.

### Point d’étape du 24 décembre 2026

**Lot 0 : cadrage et socle technique** (PD-001 § 5.1), en cours. Les écrans des quatre espaces et de l'accès sont codés avec des données de démonstration.

Le modèle de données des lots 1 à 3 est en place : tables, modèles, rôles et 141 permissions (décision 0008). Les écrans ne l'utilisent pas encore.

**Lot 1 en cours** : la connexion est réelle, chaque page et chaque action demandent leur permission (décision 0009). Les pages affichent encore des données de démo.

La gestion des comptes est réelle (F-ADM-002), mots de passe provisoire et oublié compris.

Le back des profils, permissions complémentaires et délégations est fait (F-ADM-003, F-ADM-004) ; ses écrans affichent encore la démo.

**Méthode depuis le 22 décembre** : le back se fait et se teste sans être branché aux écrans ; tout se fait sur une seule branche (`lot-1/profils-delegations`) et une seule PR vers `main`.

Le back de la configuration est fait (F-CFG-001 à F-CFG-004) : identité, catalogue pédagogique, barèmes, règles de notation et de calcul.

Le back de la consultation des journaux est fait. **Le back du lot 1 est complet** ; ses écrans de profils, délégations, configuration et journaux restent à brancher.

Le back du lot 2 est fait : années scolaires, trimestres, activation, reprise de configuration, classes, matières et coefficients de l'année. Ses écrans restent à brancher.

Le back du lot 3 est fait : élèves, inscriptions, parents, enseignants, affectations et ouverture des comptes. Ses écrans restent à brancher.

Le back du lot 4 est fait : types, examens, sessions, épreuves, participants, présences et rattrapages (décision 0010). Ses écrans restent à brancher.

Le back du lot 5 est fait : saisie, contrôle, validation, verrouillage et correction des notes, anomalies, appréciations (décision 0011). Ses écrans restent à brancher.

Le back du lot 6 est fait : calcul des moyennes par examen, trimestre et année, validation, recalcul et classements (décision 0012). Ses écrans restent à brancher. Le proviseur doit encore valider les règles de calcul préparées et relire les exemples.

Le back du lot 7 est fait : décisions, règles de passage et parcours configurables, propositions, délibérations et inscriptions de l'année suivante (décision 0013). Ses écrans restent à brancher. La plateforme n'a aucune règle au départ : l'école doit saisir les siennes.

Le back du lot 8 est fait : bulletins, relevés de notes versionnés, listes, exports PDF et Excel (décisions 0014 et 0017). L'éditeur du bulletin est un écran réel ; l'écran qui génère les bulletins reste à brancher.

Le back du lot 9 est fait : contrôle, publication, suspension, retrait, correction après publication, consultation par l'élève et le parent, notifications internes (décision 0015). Ses écrans restent à brancher.

Le back du lot 10 est fait : tableau de bord, statistiques, clôture d'année, archives, sauvegardes chiffrées et restauration (décision 0016, notice `docs/restauration.md`). Ses écrans restent à brancher.

**Le back de la version 1.0 est complet** et relu ; `docs/api.md` décrit ses routes et ses opérations. Prochaine étape : brancher les écrans, lot par lot.
Pour clore le lot 0, il reste : validation des maquettes par le proviseur, CI et environnement de recette (D6), planning.

Le projet remplace la première version en PHP natif (dépôt `resultats_scolaires`), dont on reprend les acquis (sécurité, années scolaires, droits) mais pas le code.

La liste détaillée des tâches (lots, exigences, scénarios, jalons) est dans **[`AVANCEMENT.md`](AVANCEMENT.md)**.
Ce fichier-ci garde les **décisions** et le **journal**.

## Décisions en attente

| # | Question | Pourquoi c'est bloquant | À trancher avant |
|---|---|---|---|
| D32 | Calcul de l'école lu sur ses bulletins : moyenne de classe et composition à poids égal, trimestres ou semestres : à confirmer (décision 0017, W1 et W2) | Toutes les moyennes en dépendent | Mise en service |
| D33 | Seuils des mentions, et modèle 2020-2021 toujours utilisé ? (W3 et W4) | Aucun seuil n'est prérempli | Mise en service |
| D34 | Qui saisit retards, absences et félicitations ? En attendant, le titulaire ou le proviseur (W5) | MP-001 n'a pas de droit pour cela | Mise en service |
| D26 | Relevé : montrer aussi les notes qui ne comptent pas, et permettre un relevé d'une année clôturée : à confirmer | Aucun document ne le dit | Mise en service |
| D29 | Quels changements administratifs préviennent les familles (classe, départ…) ? | F-COM-004 cite l'événement sans le définir | Mise en service |
| D31 | Durée de conservation des données et des journaux | CF-001 § 7.5 la laisse à fixer. En attendant, rien n'est supprimé (décision 0016, V7) | Mise en service |
| D6 | Hébergement et base de production (MySQL 8.0.16+ ou MariaDB 10.5+, Q1 du document 09) | Contraintes, sauvegardes | Lot 0 |
| D11 | Blocage de la connexion : 5 essais puis 5 minutes (`config/auth.php`), à confirmer | Valeurs choisies faute de règle dans les documents | Lot 1 |
| D12 | Mot de passe : 8 caractères au minimum, lien de récupération valable 60 minutes, à confirmer | Valeurs par défaut de Laravel, CF-001 § 7.5 laisse la politique à préciser | Lot 1 |
| D13 | Un droit marqué « N » (créer un administrateur, clôturer une année, valider une décision finale…) ne peut pas être délégué : à confirmer | MP-001 § 3 le ferme, RB-ADM-004 parle de délégation explicite | Lot 1 |
| D14 | Si une personne perd un droit ou son compte, les délégations qu'elle a accordées continuent jusqu'à leur fin ou leur révocation : à confirmer | Aucun document ne le dit | Lot 1 |
| D16 | Peut-on retirer une matière déjà associée à une année (erreur de saisie, matière abandonnée) ? | Le modèle n'a ni statut ni date de fin pour elle, et rien ne se supprime : il faudrait une colonne | Lot 4 |
| D17 | L'ancienne année reste modifiable après l'activation de la nouvelle, jusqu'à sa clôture : à confirmer | Aucun document ne le dit | Lot 10 |
| D18 | Une classe complète refuse une validation ou un changement (effectif maximum bloquant) : à confirmer | Aucun document ne dit s'il bloque ou s'il avertit | Mise en service |
| D19 | Pendant un remplacement temporaire, l'enseignant remplacé garde son accès : à confirmer | F-ENS-004 ne le dit pas | Lot 5 |
| D20 | Une demande de changement de classe s'enregistre avec le droit « Modifier un dossier élève » : à confirmer | MP-001 ne dit pas qui peut demander | Mise en service |
| D10 | Droits exacts des six profils modèles (censeur, secrétaire…) | MP-001 § 4.2 les dit indicatifs, à définir par le proviseur | Lot 1 |

Tranchées :
- **D25** : bulletin réglé par l'école dans un éditeur, à partir de son modèle 2020-2021 ; coefficient 0 permis, contre RB-PED-003 → `docs/decisions/0017`.
- **D30** : clôture, statistiques, sauvegardes et restauration, réponses V1 à V7 (clôture exceptionnelle motivée, droit de restaurer donné sur le serveur, seuil de réussite saisi par l'école) → `docs/decisions/0016`.
- **D27** : publication et notifications, réponses U1 à U7 (rang au choix, suspension et retrait dès maintenant, correction d'une note publiée sur demande, republication par une personne) → `docs/decisions/0015`.
- **D28** : écran `auth/verifiez-email` retiré, il doublait « Lien envoyé ».
- **D5** : `dompdf` pour les PDF et `PhpSpreadsheet` pour Excel, sans rien à installer sur le serveur → `docs/decisions/0014`.
- **D4** : `brick/math` pour les calculs exacts, déclarée dans `composer.json`.
- **D24** : délibérations et progression, tout se configure ; fin d'année seulement ; une personne choisit la classe suivante ; une décision validée peut changer avant la nouvelle inscription → `docs/decisions/0013`.
- **D21, D23** : calcul des résultats, réponses R1 à R9 (moyenne générale par matière ; rangs 1, 1, 3 ; trimestres à poids égal ; « remplacement » efface toujours la première note) → `docs/decisions/0012`.
- **D15** : absence injustifiée et non évalué comptent zéro ; arrondi à 3 décimales au départ, modifiable de 0 à 4 ; pas de départage, même rang à égalité → `docs/decisions/0012` § 1.
- **Modèle de données des notes** ; on ne valide pas ses propres notes, sauf le proviseur ; une note manquante bloque la validation, sauf dérogation motivée → `docs/decisions/0011`.
- **Modèle de données des examens** ; un devoir et une composition ont le même poids, un rattrapage n'est jamais obligatoire, un examen clos ne se rouvre pas → `docs/decisions/0010`.
- **D9** : consultations liées à leurs classes données d'office aux enseignants, le reste accordé un par un → `docs/decisions/0009`.
- **Modèle de données** des lots 1 à 3, avec H1 à H9 et Q1 à Q7 du document 09 → `docs/decisions/0008`.
- **D7** : reprise de l'identité seulement, pas des notes (Q6 du document 09).
- **D2** : Livewire 4, composants à classe → `docs/decisions/0006`.
- **D1** : un seul établissement, migrable plus tard → `docs/decisions/0003`.
- **D3** : Spatie + couche périmètres et délégations → `docs/decisions/0004`.
- **D8** : Laravel Boost installé → `docs/decisions/0005`.
- Contrôles de formulaire maison (pas de `<select>` ni `datetime-local` natifs) → `docs/decisions/0007`.

Points fonctionnels encore ouverts dans les documents : voir PD-001 § 10 (règles de calcul annuel, bulletins, conseils de classe…).

## Journal

Une ligne par session : date, ce qui a été fait, décisions prises.

- **2026-12-15** — Mise en place des fondations : architecture, règles, mémoire, tokens de design. Aucune page ni migration métier.
- **2026-12-15** — Tokens recalés sur le canevas Claude Design (bleu `#1265B5` / `#104895`, Inter, rayons 8/12). D1, D3, D8 tranchées ; Spatie et Boost installés. D2 tranchée : Livewire.
- **2026-12-16** — Gabarits restructurés d'après le canevas (`layouts/app` → `espace` → administration / enseignant ; `acces`), menus centralisés dans `App\Support\Navigation`, choix de l'espace sur `/` (maquette 2). Composants ui : entete-page, select, date-heure, checkbox, radio, input, dialogue. Décision 0007. Branche `lot-0/gabarits`. Toujours sans auth ni Policy (SEC-001, SEC-002 : lot 1).
- **2026-12-20** — Écrans d'accès d'après le canevas « Refonte des écrans » : connexion, mot de passe oublié, lien envoyé (gabarit `layouts/connexion`, contrôleurs `ConnexionController` et `MotDePasseOublieController`, icônes eye / eye-off / mail). Maquettes seulement : aucune authentification ni e-mail réel (lot 1). Écrans 5 (nouveau mot de passe) et 6 (lien expiré) du canevas pas encore codés. Branche `lot-0/ecrans-acces`.
- **2026-12-22** — Suivi mis à jour après les sessions du 18 au 20 décembre : écrans administration, enseignant, élève, parent et accès codés d'après la maquette (données de démo). Toutes les pages parcourues en local : une erreur 500 et quatre écrans sans lien, notés dans les anomalies d'`AVANCEMENT.md`. Aucune décision nouvelle ; aucune exigence F-, REC- ou AUT- validée.
- **2026-12-22** — Revue du front puis corrections : 6 anomalies corrigées avec leurs tests (1 et 3 à 7 d'`AVANCEMENT.md`), composants partagés ajoutés (DESIGN.md § 5), textes de validation et pages d'erreur en français, boutons sans action désactivés (« Bientôt disponible »). Le contrôle d'une note lit le barème (`App\Rules\NoteSurBareme`), plus de 20 en dur. Aucune décision nouvelle ; champ « motif » de la délibération à faire valider avec les maquettes.
- **2026-12-22** — Branche `lot-0/ecrans-acces` récupérée (seule branche qui avait du nouveau), puis tout le travail du 22 réuni dans la branche `lot-0/revue-front`. Ses écrans passent par `x-ui.field` ; `/connexion/erreur` utilise la même page de connexion, l'ancienne vue `auth/connexion` est retirée. Suivi court ajouté dans le Drive ; la source reste `AVANCEMENT.md`. Aucune décision nouvelle.
- **2026-12-22** — PR n° 4 ouverte (`lot-0/revue-front` vers `main`). MCD (document 09) relu puis traduit en 11 migrations, 36 modèles, énumérations et factories ; 141 permissions tirées de MP-001. Décision 0008, D7 tranchée, D9 et D10 ouvertes. Schéma testé sur SQLite, MariaDB et MySQL. Branche `lot-0/modele-donnees`.
- **2026-12-22** — PR n° 5 ouverte (modèle de données, vers `lot-0/revue-front`). Lot 1 commencé : connexion par identifiant, journal des connexions, blocage, déconnexion, comptes coupés à chaque requête (Livewire compris), espaces fermés par rôle, commande du premier proviseur, comptes de démo. AUT-010 conforme. Case « Ouvrir directement cet espace » et mention « Dernier utilisé » retirées : aucune donnée ne les porte. D11 ouverte. Branche `lot-1/connexion`.
- **2026-12-22** — Tout le travail réuni dans `main` par les PR n° 4, n° 5 et la PR de `lot-1/connexion`. Tableau « Front et back » ajouté dans `AVANCEMENT.md`.
- **2026-12-22** — Droits par page : `Autorisation::peut()` (compte actif, permission ou délégation, périmètre), une permission par page et par action, menus et boutons filtrés, gabarit `delegue` retiré. D9 tranchée, décision 0009. Refus d'AUT-009 et AUT-011 testés, scénarios à rejouer avec les vraies opérations. Branche `lot-1/droits-par-page`.
- **2026-12-22** — Gestion des comptes : création avec mot de passe provisoire montré une seule fois (MCD Q2, pas d'invitation par courriel), modification, activation, désactivation, suspension, réinitialisation, première connexion, mot de passe oublié par courriel, lien expiré. Chaque opération est au journal. Agir sur un compte d'administration demande aussi le droit d'en créer un ; le dernier proviseur actif ne peut pas être coupé. AUT-009 conforme. D12 ouverte. Même branche.
- **2026-12-22** — Back des profils, permissions complémentaires et délégations, sans toucher aux écrans : Actions dans `Administration/Profils` et `Administration/Droits`, règles communes dans `Autorisation\Transmission` (on ne transmet que ses propres droits, dans son périmètre et sa durée ; pas de redélégation ; jamais ses propres droits). Six profils modèles posés sans droits. AUT-011 conforme. D13 et D14 ouvertes. Branche `lot-1/profils-delegations`.
- **2026-12-22** — Suivi mis à jour (indicateurs : 1 exigence, 3 scénarios AUT). Une seule branche et une seule PR à partir de maintenant ; règle § 9 ajustée.
- **2026-12-22** — PR n° 7 fusionnée dans `main` (droits, comptes, profils, délégations) ; la suite part de la même branche dans une nouvelle PR. Back de la configuration, sans toucher aux écrans : Actions dans `Configuration` et `Pedagogie`. Les règles de notation et de calcul se préparent puis se valident ; une version validée se fige et reste dans l'historique. Un barème utilisé garde ses valeurs. Ces opérations demandent un droit sur tout l'établissement (`Autorisation::exigerPartout`). `Manques::liste()` dit ce qui manque avant de calculer (RB-CFG-004). D15 ouverte.
- **2026-12-22** — Back de la consultation des journaux (`Audit\ConsultationJournal`) : chacun ne lit que sa part (global, notes, permissions, ses propres opérations), avec filtres. Les journaux refusent aussi les modifications en masse par les modèles (RB-AUD-003). Fuite corrigée : la fiche d'un compte montrait les changements de permissions à un délégué. Sept branches déjà fusionnées supprimées, en local et sur GitHub. Back du lot 1 complet.
- **2026-12-22** — PR n° 8 fusionnée. Back du lot 2, sans toucher aux écrans : Actions dans `AnneesScolaires` et `Pedagogie`, `Pedagogie\ProgrammeClasse` pour les matières et le coefficient d'une classe (classe, puis série, puis niveau). Une année clôturée refuse toute écriture (`ModifieAnnee`). Une reprise se prépare puis se valide, et copie de nouvelles lignes. Un changement de coefficient ne vaut jamais pour des jours passés. AUT-015 conforme. D16 et D17 ouvertes. `composer audit` signale des failles dans Symfony, Guzzle et CommonMark : mise à jour à autoriser.
- **2026-12-22** — Symfony, Guzzle et CommonMark mis à jour (failles signalées par `composer audit`, plus aucune). Back du lot 3, sans toucher aux écrans : Actions dans `Eleves`, `Parents`, `Enseignants` et `Administration\Comptes\OuvrirCompte`. Les statuts d'inscription suivent la page 8 du MCD : une inscription validée se suspend ou se termine, elle ne s'annule plus. Le droit est vérifié sur la classe ou l'élève visé (`Autorisation::exiger`). Une affectation finie coupe l'accès seule. Passage et redoublement attendent une décision validée (lot 7). AUT-001 conforme. D18 à D20 ouvertes.
- **2026-12-22** — Proposition de modèle de données des examens rédigée : dix tables, configuration copiée dans l'examen, rattrapage relié à l'épreuve initiale. Aucune migration.
- **2026-12-22** — Proposition acceptée (décision 0010), puis back du lot 4 sans toucher aux écrans : 2 migrations, 10 modèles, Actions dans `Examens`. Un examen copie sa configuration ; après l'ouverture, un changement demande un motif et, s'il touche les résultats, une nouvelle validation. Périmètre « examen » ouvert. REC-010 et REC-011 conformes côté back. Schéma et tests des examens vérifiés sur SQLite et MariaDB. D21 ouverte.
- **2026-12-22** — Proposition de modèle de données des notes rédigée : cinq tables, état de saisie par classe et par épreuve, corrections tracées. Aucune migration. D22 ouverte.
- **2026-12-23** — Proposition acceptée (décision 0011, D22 tranchée), puis back du lot 5 sans toucher aux écrans : 1 migration, 5 modèles, Actions dans `Notes`, contrôles dans `Support/Notes`. Un examen ne se clôture que si toutes ses feuilles sont verrouillées. REC-012 à 014 conformes côté back ; AUT-002, 007, 008 et 013 conformes.
- **2026-12-24** — D4 et D15 tranchées. Moteur de calcul écrit en PHP pur : conversion, absences, rattrapages, moyennes par matière et générale (deux méthodes), arrondi ou troncature, classement. Calculs en fractions exactes. Proposition de tables rédigée, aucune migration. D23 ouverte.
- **2026-12-24** — Proposition acceptée (décision 0012, D21 et D23 tranchées), puis back du lot 6 sans toucher aux écrans : 1 migration, 7 modèles, Actions dans `Resultats`, lecture des notes dans `Support/Resultats`. Chaque calcul est une version ; l'officielle reste jusqu'à la validation de la suivante. REC-015 à 017 conformes côté back. Schéma et tests des résultats vérifiés sur SQLite et MariaDB. Règles de l'école préparées, à valider par le proviseur.
- **2026-12-24** — Proposition du lot 7 rédigée : décisions, règles, seuils et parcours entièrement configurables, à la demande de l'utilisateur. Aucune migration. D24 ouverte.
- **2026-12-24** — Proposition acceptée (décision 0013, D24 tranchée), puis back du lot 7 sans toucher aux écrans : 1 migration, 8 modèles, Actions dans `Progression`, moteur de règles dans `app/Calcul`. Aucun seuil dans le code. REC-008 et REC-018 conformes côté back. Schéma et tests vérifiés sur SQLite et MariaDB. L'énumération `DecisionDeliberation` (maquette) disparaîtra au branchement de l'écran.
- **2026-12-24** — PR n° 9 fusionnée. Back du lot 8 sans toucher aux écrans, bulletin mis en attente à la demande de l'utilisateur : 1 migration, 1 modèle, Actions dans `Documents`, dompdf et PhpSpreadsheet installés avec son accord. AUT-012 conforme. Dossiers `Progression` renommés `Deliberations`, comme prévu dans `architecture.md`. Schéma et tests des documents vérifiés sur SQLite et MariaDB. D5 tranchée, D25 et D26 ouvertes.
- **2026-12-24** — PR n° 10 relue (écran « Vérifiez votre e-mail ») : aucune route ne l'affiche, ses liens visent l'ancienne version PHP et il double `espaces/acces/lien-envoye`. Notée en anomalie 8, D28 ouverte. Proposition du lot 9 rédigée, aucune migration. D27 ouverte.
- **2026-12-24** — Proposition acceptée (décision 0015, D27 et D28 tranchées), puis back du lot 9 sans toucher aux écrans : 1 migration, 6 modèles, Actions dans `Publication` et `Notifications`. Ce que lit une famille est figé au moment de publier. Une note publiée ne se corrige plus directement. AUT-003 à 006 conformes ; REC-020 à 023 conformes côté back. Schéma et tests vérifiés sur SQLite et MariaDB. D29 ouverte.
- **2026-12-24** — Proposition du lot 10 rédigée : quatre tables, clôture et archives sans nouvelle table. Aucune migration. D30 et D31 ouvertes.
- **2026-12-24** — Proposition acceptée (décision 0016, D30 tranchée), puis back du lot 10 sans toucher aux écrans : 1 migration, 4 modèles, Actions dans `Sauvegardes`, `Statistiques` et `AnneesScolaires`, quatre commandes de serveur. Aucun outil installé. AUT-014 conforme : les 15 scénarios AUT passent ; REC-024 à 026 conformes côté back. Sauvegarde et restauration vérifiées sur SQLite et MariaDB, y compris avec 170 000 lignes. Reste un deuxième emplacement et un essai sur la recette (D6).
- **2026-12-24** — Deux bulletins de l'école reçus. Décision 0017 (D25 tranchée) : calcul de l'école (notes de classe puis composition), semestres, coefficient 0, moteur de bulletin et éditeur visuel réellement branché, bulletin publié aux familles. 1 migration, 1 modèle. REC-019 conforme côté back, AUT-006 rejoué sur le bulletin ; le vrai bulletin 2020-2021 sert de cas de calcul. Vérifié sur SQLite et MariaDB, et dans un navigateur. D32 à D34 ouvertes.
- **2026-12-24** — Revue du back de la version 1.0 : dix problèmes corrigés, chacun avec son test (anomalies 9 à 18 d'`AVANCEMENT.md`), et anciens dossiers `Progression` retirés. Guide du backend écrit (`docs/api.md`), avec un test qui vérifie qu'il cite chaque route et chaque opération. Pas d'API REST : la plateforme n'en a pas besoin aujourd'hui. Vérifié sur SQLite et MariaDB. Aucune décision nouvelle.
- **2026-12-24** — Page `/documentation` dans la plateforme, à la demande de l'utilisateur, sans rien installer : guides par profil, étapes de l'année avec schémas, recherche, partie technique réservée au proviseur. Les textes sont dans `docs/guide/` ; chacun ne lit que les guides de ses espaces. Pas d'API REST pour l'instant : l'utilisateur a préféré cette page.
- **2027-01-02** — Suite à l’audit UX : fermeture des panneaux et erreurs locales, clavier, contraste, périodes et première classe guidées, pagination des élèves et retour aux listes filtrées (F-ADM-002, F-ANN-003, F-PED-003, F-ELE-001, F-ENS-001). La recherche reste en session, sans nom dans l’adresse. Tests des composants et des parcours ; vérification visuelle après compilation à poursuivre.
- **2027-01-02** — Notes : commandes persistantes, résumé avec liens vers les erreurs, effacement des erreurs après correction (F-NOT-001, F-NOT-002, REC-012). Familles : bilan et documents avant les matières (REC-020). Tests sur 40 élèves et 15 matières, sans changer les règles de calcul ou de publication.
