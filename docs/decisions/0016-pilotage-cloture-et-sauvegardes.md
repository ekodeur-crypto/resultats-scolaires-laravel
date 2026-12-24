# 0016 — Pilotage, clôture, archives et sauvegardes (lot 10)

> **Statut** : acceptée le 24 décembre 2026, avec les réponses V1 à V7 (§ 9).

Références : F-STA-001, F-STA-002, F-ANN-005, F-ARC-001 à 006, F-SAU-001 à 006, RB-STA-001 à 005, RB-ANN-005,
RB-ANN-007, RB-ARC-001 à 006, RB-SAU-001 à 006, REC-024 à 026, AUT-014.

Hors lot (version 1.1) : réouverture d'une année (F-ANN-006), analyses détaillées, comparaison entre années et export
des statistiques (F-STA-003 à 006).

## 1. Ce qui existe déjà

- Une année clôturée refuse toute écriture ; `operations_annees` garde l'auteur, le motif et les anomalies d'une clôture.
- Rien ne se supprime : examens, notes corrigées, calculs, décisions, relevés et publications gardent leurs versions
  (F-ARC-001 à 004, RB-ARC-002 à 004).

La clôture et les archives ne demandent donc **aucune nouvelle table**.

## 2. Tables à créer

```mermaid
erDiagram
    users ||--o{ reglages_statistiques : "prepare et valide"
    users ||--o{ reglages_sauvegardes : "modifie"
    users |o--o{ sauvegardes : "declenche"
    sauvegardes ||--o{ restaurations : "sert a"
    sauvegardes |o--o{ restaurations : "copie de securite"
    users |o--o{ restaurations : "execute"
```

| Table | Contenu |
|---|---|
| `reglages_statistiques` | seuil de réussite et tranches de moyennes ; versions préparées puis validées, comme les règles de calcul |
| `reglages_sauvegardes` | actives ou non, heure, nombre de sauvegardes gardées, opérations critiques qui en déclenchent une |
| `sauvegardes` | date, origine (automatique, manuelle, avant une opération), auteur, fichier, taille, empreinte, état, date et résultat du dernier contrôle, date de retrait du fichier |
| `restaurations` | sauvegarde choisie, copie de sécurité faite juste avant, auteur, date, motif, résultat |

## 3. Tableau de bord et statistiques

- **Tableau de bord** : élèves inscrits, classes, enseignants, examens ouverts, saisies incomplètes, résultats en attente
  de validation, pour l'année courante.
- **Statistiques** : moyenne, taux de réussite, répartition par tranches et résultats par matière ; pour l'établissement,
  une classe ou une matière.
- **Source** : seulement les calculs validés (RB-STA-001). Une classe non validée est nommée, pas comptée.
- **Périmètre affiché** : année, période, classes comptées, nombre d'élèves, élèves sans moyenne (RB-STA-002).
- **Toujours à jour** : les chiffres sont lus au moment de l'affichage, jamais enregistrés (RB-STA-004).
- **Seuil de réussite** : aucun document ne le donne. Tant que l'école n'a pas validé le sien, le taux ne s'affiche pas.
- **Droits** : un enseignant voit ses classes et ses matières ; élèves et parents ne voient aucune statistique de classe.

## 4. Clôture d'une année

| Contrôle | Niveau |
|---|---|
| Examens ni clos ni annulés | Bloquant |
| Feuilles de notes non verrouillées, demandes de correction ouvertes | Bloquant |
| Résultats des trimestres ou de l'année non validés, ou à refaire | Bloquant |
| Élèves sans décision validée | Bloquant |
| Inscriptions encore en préparation ou en attente | Bloquant |
| Résultats non publiés, ou publication suspendue | Avertissement |
| Élèves qui passent ou redoublent sans inscription préparée pour l'année suivante | Avertissement |

- Le contrôle se consulte à tout moment ; il est refait au moment de clôturer.
- Une sauvegarde vérifiée est faite juste avant. Si elle échoue, l'année ne se clôture pas.
- Une année en préparation ne se clôture pas.
- Après la clôture : consultation seule. Suspendre ou retirer une publication reste possible (décision 0015).

## 5. Archives

- **Années clôturées** : liste avec le nombre de classes et d'élèves, puis accès aux données en lecture.
- **Parcours d'un élève** (F-ARC-005) : pour chaque année, sa classe, ses résultats officiels, ses décisions et ses
  documents, avec leurs anciennes versions.
- **Élève et parent** : seulement ce qui a été publié, années passées comprises (REC-021, REC-022).
- **Enseignant** : seulement les classes et matières de ses affectations.

## 6. Sauvegardes

- **Contenu** : toute la base et les logos de l'école, dans un seul fichier.
- **Protection** : fichier chiffré, car il contient les données des élèves. La clé est sur le serveur, jamais dans le
  dépôt ni dans la sauvegarde. **Clé perdue = sauvegardes illisibles** : l'école doit en garder une copie ailleurs.
- **Fabrication en PHP**, sans programme à installer : l'hébergement n'est pas connu (D6) et `mysqldump` peut y manquer.
- **Vérification** : relecture, empreinte, déchiffrement et nombre de lignes par table. Seule une sauvegarde vérifiée peut
  être restaurée.
- **Emplacement séparé** (F-SAU-006) : réglé sur le serveur. En local, un dossier à part suffit pour travailler, mais ce
  n'est **pas** conforme ; il faudra un vrai deuxième emplacement avant la mise en service.
- **Rotation** : les fichiers les plus anciens sont retirés au-delà du nombre choisi. Leur ligne reste au registre, et la
  dernière sauvegarde vérifiée n'est jamais retirée.
- **Planification** : elle demande une tâche régulière sur le serveur (cron). Sans elle, seules les sauvegardes manuelles
  et d'avant opération fonctionnent.

## 7. Restauration

```mermaid
flowchart TD
    A[Choisir une sauvegarde verifiee] --> B[Motif et mot de passe]
    B --> C[Copie de securite de l'etat actuel]
    C -->|echec| X[Arret : rien ne change]
    C --> D[Plateforme fermee aux autres]
    D --> E[Remplacer les donnees]
    E -->|echec| F[Remettre la copie de securite]
    E --> G[Controler puis rouvrir]
    F --> G
    G --> H[Inscrire auteur, date, motif, resultat]
```

- **Ce qui est perdu** : tout ce qui a été saisi depuis la sauvegarde. L'écran doit le dire avec les deux dates.
- **Ce qui reste** : le registre des sauvegardes, celui des restaurations et le journal d'audit ne reviennent pas en
  arrière. Sinon, la trace de la restauration disparaîtrait avec elle (RB-SAU-006, RB-AUD-003).
- **Même version** : une sauvegarde faite avec une autre version de la base est refusée ; la notice dira comment faire.
- **Tout le monde est déconnecté** après une restauration.
- **Notice** : une page explique la procédure, y compris quand la plateforme ne démarre plus.

## 8. Cas concrets

1. Une classe n'a pas de décision validée : la clôture est refusée et nomme la classe.
2. Le proviseur clôture malgré ce blocage : motif obligatoire, anomalies gardées avec l'opération.
3. Une moyenne est corrigée puis validée : les statistiques changent à l'affichage suivant.
4. Une seule classe sur deux est validée : les chiffres portent sur elle, et l'autre est citée comme non comptée.
5. La sauvegarde de la nuit est abîmée : le contrôle la marque en échec et elle ne peut pas être restaurée.
6. Un administrateur délégué tente de restaurer : refus, tracé au journal (AUT-014).
7. La restauration échoue au milieu : l'état d'avant est remis, et l'échec est inscrit.

## 9. Réponses

| # | Question | Réponse |
|---|---|---|
| V1 | Peut-on clôturer malgré un point bloquant ? | Oui, le proviseur seul, avec un motif et la liste des anomalies gardée |
| V2 | Peut-on clôturer l'année courante avant d'avoir activé la suivante ? | Oui ; elle reste l'année affichée, en lecture seule, jusqu'à l'activation de la suivante |
| V3 | Qui peut restaurer ? | Personne au départ. Le droit se donne à une personne nommée, par une commande sur le serveur |
| V4 | Quelles opérations déclenchent une sauvegarde avant ? | La clôture et la restauration, toujours ; l'activation d'une année et la validation des décisions au choix de l'école |
| V5 | Fréquence et nombre de sauvegardes au départ ? | Chaque nuit à 2 h, 30 gardées ; modifiable |
| V6 | Quel est le seuil de réussite, et quelles tranches ? | L'école les saisit ; aucun seuil dans le code. Tranches de départ : celles de la maquette (0–5, 5–10, 10–15, 15–20) |
| V7 | Combien de temps garder les données et les journaux ? | Rien n'est supprimé tant que l'école n'a pas fixé de durée |

V3 suit MP-001 § 3 : la restauration n'est ouverte à aucun profil d'office, pas même au proviseur, et le document prévoit
« un responsable technique habilité ».

## 10. Précisions apportées par le code

- **Droit de restaurer** : MP-001 § 3.17 l'écarte (« N ») pour tout autre profil que le proviseur. La commande ne le donne
  donc qu'à un compte proviseur ; un responsable technique sans ce profil passe par la commande du serveur.
- **Échec d'une restauration** : le remplacement est une seule transaction. S'il échoue, elle s'annule ; la copie de sécurité
  sert à revenir en arrière après une restauration réussie.
- **Comptes** : un compte créé depuis la sauvegarde reste, désactivé, pour que le journal garde son auteur. Un compte coupé
  depuis reste coupé. Les rôles, permissions et mots de passe reviennent à ceux de la sauvegarde.
- **Serveur neuf** : un fichier inconnu du registre remplace tout, journaux compris (`docs/restauration.md`).
- **Rotation** : le nombre gardé s'applique à chaque origine (automatique, manuelle, avant une opération).
- **Échec de la sauvegarde de la nuit** : trois essais, un tous les quarts d'heure.
- **Clôture** : un trimestre sans aucun examen pour une classe n'est pas exigé. Les inscriptions suspendues sont signalées
  sans bloquer. Sans point bloquant, le motif n'est pas demandé.
- **Moyenne des statistiques** : calculée sur les valeurs exactes ; le taux et les tranches, sur la valeur affichée.
- **Réglage des sauvegardes** : demande « Modifier les paramètres généraux », car MP-001 n'a pas de ligne pour lui.
