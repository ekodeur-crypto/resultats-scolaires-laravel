# 0010 — Modèle de données des examens (lot 4)

- **Date** : 2026-12-22
- **Statut** : acceptée
- **Sources** : F-EXA-001 à 007, F-PED-005, RB-EXA-001 à 008, RB-PED-002 à 005, CF-001 § 4.4 et § 5.2, MP-001 § 3.7

## 1. L'idée en bref

- Un **examen** appartient à une année et à un trimestre. Il concerne une ou plusieurs classes.
- Il contient des **épreuves** (Maths écrit, Anglais oral…), rangées si besoin dans des **sessions** (lundi matin).
- À sa création, l'examen **copie** les coefficients, les barèmes et les règles d'absence. Ce qui change ensuite dans la configuration ne le touche plus.
- Chaque élève a une **participation** à l'examen, puis une ligne par épreuve : présent, absent, dispensé…
- Un **rattrapage** est une nouvelle épreuve reliée à la première. Les deux restent.

## 2. Schéma

```mermaid
erDiagram
    annees_scolaires ||--o{ examens : contient
    periodes ||--o{ examens : situe
    types_examens ||--o{ examens : classe
    examens ||--|{ examens_classes : concerne
    classes_annuelles ||--o{ examens_classes : participe
    examens_classes ||--|{ examens_matieres : configure
    matieres ||--o{ examens_matieres : evalue
    examens ||--o{ sessions_examens : organise
    examens ||--|{ epreuves : comporte
    sessions_examens |o--o{ epreuves : regroupe
    matieres ||--o{ epreuves : porte
    epreuves |o--o{ epreuves : rattrape
    epreuves ||--|{ epreuves_classes : passe
    examens_matieres ||--o{ epreuves_classes : applique
    examens ||--o{ participations : reunit
    inscriptions ||--o{ participations : donne
    participations ||--o{ participations_epreuves : detaille
    epreuves ||--o{ participations_epreuves : recoit
    examens ||--o{ operations_examens : trace

    examens {
        string code
        string intitule
        string statut
        decimal coefficient
        string regle_rattrapage
        datetime configuration_validee_le
    }
    examens_matieres {
        decimal coefficient
        boolean obligatoire
    }
    epreuves {
        string libelle
        string nature
        date date
        decimal note_minimale
        decimal note_maximale
        decimal poids
    }
    participations {
        string origine
        string statut
    }
    participations_epreuves {
        string statut
        text justification
    }
```

## 3. Les dix tables

Comme aux lots 1 à 3 : rien ne se supprime, notes et coefficients en `DECIMAL`, statuts en texte avec une énumération PHP.

### `types_examens` : devoir, composition, examen blanc… (F-EXA-001)

| Colonne | Type | Rôle |
|---|---|---|
| `code`, `libelle` | texte, uniques | Nom du type |
| `coefficient_defaut` | decimal(5,2) | Proposé à la création d'un examen |
| `regle_rattrapage_defaut` | texte, facultatif | Proposée à la création |
| `actif` | booléen | Un type se désactive, ne se supprime pas |

Un examen personnalisé prend un type créé par l'école. Pour repartir d'un ancien examen, on le **duplique**.

### `examens` (F-EXA-002, RB-EXA-001, RB-EXA-002)

| Colonne | Type | Rôle |
|---|---|---|
| `annee_scolaire_id`, `periode_id`, `type_examen_id` | clés | La période doit être de la même année |
| `code` | texte | Unique dans l'année |
| `intitule`, `date_debut`, `date_fin` | | Dates comprises dans la période |
| `statut` | texte | Voir § 4 |
| `coefficient` | decimal(5,2) | Poids de l'examen dans le trimestre (réponse E1) |
| `base_commune` | decimal(5,2) | Copiée des règles de notation |
| `regle_absence_justifiee`, `regle_absence_injustifiee`, `regle_dispense`, `regle_non_evalue` | texte | Copiées, puis ajustables pour cet examen (RB-NOT-006) |
| `note_hors_bareme` | texte | Copiée : refuser ou signaler |
| `regle_rattrapage` | texte, facultatif | Meilleure note, dernière note ou remplacement |
| `parametres_notation_id`, `parametres_calcul_id` | clés | Versions d'origine ; elles sont déjà figées |
| `configuration_validee_le`, `configuration_validee_par_id` | facultatifs | Vides : la configuration est à valider (ou à revalider) |

### `examens_classes` et `examens_matieres` : la configuration gardée (F-EXA-006, RB-EXA-007)

| Table | Colonnes | Règle |
|---|---|---|
| `examens_classes` | `examen_id`, `classe_annuelle_id`, `annee_scolaire_id` | Une ligne par classe, de la même année que l'examen |
| `examens_matieres` | `examen_id`, `classe_annuelle_id`, `matiere_id`, `coefficient`, `obligatoire` | Une ligne par classe et par matière ; coefficient strictement positif |

Le coefficient est **par classe**, car le même examen peut réunir une 3e et une Terminale. Il est calculé par `ProgrammeClasse` (classe, puis série, puis niveau), puis copié ici.

### `sessions_examens` et `epreuves` (F-EXA-003, RB-EXA-005)

| Table | Colonnes | Règle |
|---|---|---|
| `sessions_examens` | `examen_id`, `libelle`, `date`, `heure_debut`, `heure_fin` | Facultative : un simple devoir n'en a pas besoin |
| `epreuves` | `examen_id`, `session_examen_id` (facultatif), `matiere_id`, `libelle`, `nature`, `date`, `heure_debut`, `duree_minutes`, `consignes` | Nature : écrit, oral ou pratique |
| | `bareme_id`, `note_minimale`, `note_maximale`, `pas` | Barème d'origine, et ses valeurs copiées |
| | `poids` | Poids dans la matière si elle a plusieurs épreuves ; 1 par défaut |
| | `epreuve_initiale_id` (facultatif) | Rempli : c'est un rattrapage |

Le nom `sessions` seul est déjà pris par Laravel.

### `epreuves_classes` : quelle classe passe quelle épreuve

`epreuve_id`, `examen_id`, `classe_annuelle_id`, `matiere_id`. Une épreuve commune à six classes a six lignes.
C'est aussi la **feuille de notes** du lot 5 : une classe, une épreuve, un état de saisie.

### `participations` : les élèves de l'examen (F-EXA-004, RB-EXA-004)

| Colonne | Rôle |
|---|---|
| `examen_id`, `inscription_id`, `annee_scolaire_id` | Un élève une seule fois par examen, avec une inscription de la même année |
| `classe_annuelle_id` | Sa classe **au moment de l'examen** : un changement de classe ne la modifie pas (RB-ELE-007) |
| `origine` | `automatique` (inscription validée) ou `ajout_autorise` |
| `statut` | `active` ou `retiree` |
| `motif` | Obligatoire pour un ajout ou un retrait à la main |

### `participations_epreuves` : présent, absent, dispensé (F-EXA-007)

| Colonne | Rôle |
|---|---|
| `participation_id`, `epreuve_classe_id` | Une ligne par élève et par épreuve de sa classe |
| `statut` | Vide = pas encore relevé. Sinon : présent, absence justifiée, absence injustifiée, dispensé, non évalué, rattrapage prévu |
| `justification` | Motif ou pièce présentée |

Au lot 5, la **note** se rattachera à cette ligne. Une note vide reste donc distincte d'une absence, et jamais zéro (RB-NOT-004, RB-NOT-005).

### `operations_examens` : l'historique (RB-EXA-008)

`examen_id`, `user_id`, `operation`, `statut_avant`, `statut_apres`, `motif`, `changements` (JSON), `effectuee_le`. Même principe que `operations_annees`. Le journal d'audit est écrit en plus.

### Tables existantes modifiées

`perimetres` reçoit `examen_id` : le périmètre « examen » est prévu par MP-001 § 5.1 et refusé jusqu'ici (décision 0008).

`periodes` et `inscriptions` reçoivent un index unique `(id, annee_scolaire_id)`, nécessaire aux clés composées du § 5. Le tout dans une nouvelle migration.

## 4. Vie d'un examen

```mermaid
stateDiagram-v2
    [*] --> brouillon
    brouillon --> valide : valider la configuration
    valide --> brouillon : modifier
    valide --> ouvert : ouvrir la saisie
    ouvert --> clos : clôturer
    brouillon --> annule : annuler (motif)
    valide --> annule : annuler (motif)
    clos --> [*]
    annule --> [*]
```

- **Valider** demande : au moins une classe, une épreuve par matière, un coefficient partout, des dates, un barème et les règles d'absence (RB-EXA-003).
- **Une fois ouvert**, changer un coefficient, un barème ou une règle demande un motif et vide `configuration_validee_le`. Il faut revalider avant de valider des notes ou de calculer (RB-EXA-008).
- **Rattrapage** : impossible tant que `regle_rattrapage` est vide (RB-EXA-006).

Les écrans actuels ont trois états (brouillon, en cours, clos). « Validé » vient de CF-001 § 5.2, étapes 7 et 8. « Annulé » s'ajoute, car rien ne se supprime.

## 5. Ce que la base garantit elle-même

| Règle | Moyen |
|---|---|
| Classe, période et examen de la même année | Clés étrangères composées avec `annee_scolaire_id` |
| Épreuve d'une classe : matière prévue pour cette classe dans cet examen | Clé composée vers `examens_matieres` |
| Pas de doublon : code d'examen, classe, matière, participation, présence | Index uniques |
| Rattrapage dans la même matière et le même examen que l'épreuve initiale | Clé composée vers `epreuves` |
| Rien ne se supprime | Clés en `RESTRICT` et trait `NonSupprimable` |

Coefficients positifs, dates et passages d'état sont contrôlés par les modèles et les Actions.

## 6. Vérification sur des cas concrets

| Cas | Résultat avec ce modèle |
|---|---|
| Le coefficient de Maths passe de 4 à 5 en janvier | L'examen de novembre garde 4 dans `examens_matieres` (RB-PED-005) |
| Une composition pour six classes sur deux semaines | Un examen, six lignes de classes, des sessions, des épreuves indépendantes (REC-011) |
| Français : rédaction sur 20 et oral sur 10 | Deux épreuves, chacune son barème et son poids |
| Folly est absent en Maths avec un justificatif, puis rattrape | Première ligne « absence justifiée », seconde ligne sur l'épreuve de rattrapage ; les deux restent |
| Un élève change de classe après l'examen | Sa participation garde l'ancienne classe |
| Un élève arrive après l'examen | Aucune participation : rien n'est « manquant » pour lui |
| Un élève quitte l'école avant l'examen | Il est retiré avec un motif ; la ligne reste |

## 7. Réponses

| # | Question | Réponse |
|---|---|---|
| E1 | Un devoir et une composition comptent-ils autant dans le trimestre ? | Oui : coefficient 1 pour tous les types. L'école peut le changer par type ou par examen |
| E2 | Où placer le rattrapage ? | Dans le même examen, possible pour un devoir comme pour un examen, jamais obligatoire |
| E4 | Si l'élève manque aussi le rattrapage ? | Règle d'absence de l'examen |
| E5 | Un examen clos peut-il être rouvert ? | Non |
| E7 | Un élève sans inscription validée peut-il participer ? | Oui, sur autorisation avec un motif |

Sans réponse, la proposition est gardée : E3 (« dernière note » et « remplacement », décision D21 d'`ETAT.md`, à trancher avant le calcul) et E6 (pas de salles, de convocations ni de sujets dans cette version).

## 8. Précisions apportées par le code

- Une ligne de configuration retirée passe à `active = false` : elle ne s'efface pas.
- `participations_epreuves` pointe vers `epreuves_classes`, ce qui garantit que l'élève est dans la classe qui passe l'épreuve.
- Le coefficient d'une matière et la date d'une épreuve peuvent rester vides dans un brouillon ; ils sont exigés à la validation.
- Le code d'un examen est attribué par le système (`COMPO-T1-01`).
- La liste des élèves suit les inscriptions jusqu'à l'ouverture, puis ne change plus que sur décision, avec un motif.
- Après l'ouverture, tout changement demande un motif ; un coefficient, un barème, une règle, une matière ou une classe demande en plus une nouvelle validation.
- Clôturer demande que toutes les présences soient relevées. Le contrôle des notes s'ajoutera au lot 5.
- Configurer un examen demande le droit sur **toutes** ses classes ; les présences et les participants, sur la classe concernée.
- Un examen se reprend d'une année à l'autre avec `DupliquerExamen`, pas avec la reprise de configuration du lot 2.
