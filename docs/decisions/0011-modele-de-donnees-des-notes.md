# 0011 — Modèle de données des notes (lot 5)

> **Statut** : acceptée le 23 décembre 2026, avec les réponses N1 à N6 (§ 6).
> Sources : F-NOT-001 à 008, F-AUD-004, RB-NOT-001 à 013, RB-ENS-002, RB-ENS-005, RB-ENS-006, SEC-004, SEC-005, CF-001 § 5.3, MP-001 § 3.8.

## 1. L'idée en bref

- Une **feuille de notes** = une classe et une épreuve. Elle existe déjà : c'est la table `epreuves_classes` du lot 4. On lui ajoute un état.
- Une **note** se rattache à la présence d'un élève à une épreuve. Élève présent sans note = **note manquante**, jamais zéro.
- La note reste **dans son barème** (35/40 reste 35/40). La conversion sur 20 se calcule au lot 6.
- Une note verrouillée ne change que par une **correction** avec un motif. L'ancienne valeur et son auteur restent.
- L'enseignant écrit une **appréciation** par élève, par matière et par trimestre.

## 2. Schéma

```mermaid
erDiagram
    epreuves_classes ||--o{ participations_epreuves : liste
    participations_epreuves ||--o| notes : recoit
    notes ||--o{ corrections_notes : corrige
    epreuves_classes ||--o{ operations_notes : trace
    epreuves_classes ||--o{ anomalies_notes : signale
    participations_epreuves |o--o{ anomalies_notes : vise
    inscriptions ||--o{ appreciations : porte
    periodes ||--o{ appreciations : situe
    matieres |o--o{ appreciations : precise

    epreuves_classes {
        string statut_saisie
    }
    notes {
        decimal valeur
        boolean hors_bareme
        bigint auteur_id
    }
    corrections_notes {
        decimal ancienne_valeur
        decimal nouvelle_valeur
        text motif
    }
    appreciations {
        text texte
        bigint auteur_id
    }
```

## 3. Cinq nouvelles tables, une colonne ajoutée

### `epreuves_classes` : colonne `statut_saisie`

`saisie` (au départ), `soumise`, `validee` ou `verrouillee`. Voir § 4.

### `notes` (F-NOT-001, F-NOT-002)

| Colonne | Type | Rôle |
|---|---|---|
| `participation_epreuve_id` | clé, unique | L'élève, l'épreuve et la classe en découlent. Une seule note par élève et par épreuve |
| `valeur` | decimal(5,2), facultatif | Vide si la note a été effacée avant validation |
| `hors_bareme` | booléen | Vrai si l'examen accepte de signaler au lieu de refuser |
| `auteur_id`, `saisie_le` | | Auteur de la valeur actuelle ; un remplacement d'enseignant n'y touche pas (RB-ENS-005) |

Chaque changement de valeur va au **journal d'audit** : auteur, date, élève, épreuve, ancienne et nouvelle valeur (F-AUD-004).

### `corrections_notes` (F-NOT-008, RB-NOT-011)

`note_id`, `ancienne_valeur`, `nouvelle_valeur`, `ancien_auteur_id`, `motif` obligatoire, `auteur_id`, `effectuee_le`. On ajoute des lignes, on n'en modifie jamais.

### `operations_notes` : historique de la feuille (F-NOT-007)

`epreuve_classe_id`, `user_id`, `operation`, `statut_avant`, `statut_apres`, `motif`, `manquantes` (nombre de notes manquantes acceptées par dérogation), `effectuee_le`.

### `anomalies_notes` : signalées par une personne (F-NOT-006)

`epreuve_classe_id`, `participation_epreuve_id` (facultatif), `description`, `signalee_par_id`, `traitee_le`, `traitee_par_id`, `reponse`.

Les anomalies visibles dans les données ne sont pas enregistrées, elles se calculent à chaque lecture : note manquante, note hors barème, présence non relevée, note sur un élève absent.

### `appreciations` (F-NOT-005, RB-NOT-012)

| Colonne | Rôle |
|---|---|
| `inscription_id`, `periode_id`, `annee_scolaire_id` | L'élève et le trimestre, de la même année |
| `matiere_id` (facultatif) | Vide : appréciation générale |
| `texte`, `auteur_id` | Une seule par élève, trimestre et matière ; les anciennes versions sont au journal |

## 4. Vie d'une feuille de notes

```mermaid
stateDiagram-v2
    [*] --> saisie
    saisie --> soumise : soumettre
    soumise --> saisie : renvoyer (motif)
    soumise --> validee : valider
    validee --> saisie : renvoyer (motif)
    validee --> verrouillee : verrouiller
    verrouillee --> validee : déverrouiller (motif)
```

| Étape | Permission | Conditions |
|---|---|---|
| Saisir, modifier | `notes.saisir`, `notes.modifier` | Examen ouvert, épreuve passée, feuille en saisie, affectation en cours |
| Soumettre | `notes.soumettre` | Les notes manquantes sont montrées, sans bloquer |
| Renvoyer | `notes.controler` ; `notes.valider` si la feuille est validée | Motif obligatoire |
| Valider | `notes.valider` | Configuration de l'examen validée ; aucune note manquante, ou dérogation avec motif |
| Verrouiller, déverrouiller | `notes.verrouiller`, `notes.deverrouiller` | Motif pour déverrouiller |
| Corriger | `notes.corriger` | Feuille verrouillée, motif obligatoire ; la feuille reste verrouillée |

**Liens avec l'examen (lot 4)** :
- un examen ne se clôture que si toutes ses feuilles sont verrouillées ;
- une correction reste possible après la clôture, puisque l'examen ne se rouvre pas. Dans une année clôturée, elle est refusée ;
- le barème d'une épreuve ne change plus dès qu'une note y est saisie.

## 5. Vérification sur des cas concrets

| Cas | Résultat avec ce modèle |
|---|---|
| Ama est présente, sa note est oubliée | Aucune valeur : « note manquante ». La validation est bloquée ou dérogée avec un motif (REC-013) |
| Folly est absent avec un certificat | Présence « absence justifiée », pas de note possible, pas d'anomalie (REC-014) |
| L'enseignant tape 21/20 | Refusé, ou enregistré avec `hors_bareme` selon la règle de l'examen (REC-012) |
| Folly rattrape et obtient 11,5 | Une note sur l'épreuve de rattrapage ; la première absence reste |
| L'enseignant est remplacé en janvier | Ses notes gardent son nom ; il ne peut plus saisir (AUT-013) |
| Une note verrouillée passe de 12 à 14 | Une ligne de correction : 12, 14, motif, qui, quand |
| Un censeur délégué sur la 6e A | Il valide les feuilles de 6e A, aucune autre (AUT-008) |

## 6. Réponses

| # | Question | Réponse |
|---|---|---|
| N1 | Quelqu'un peut-il valider les notes qu'il a lui-même saisies ? SEC-004 sépare les droits, sans parler de la personne. | Non, sauf le proviseur |
| N2 | Peut-on valider avec des notes manquantes ? F-NOT-003 permet les deux. | Bloqué, sauf dérogation avec motif par une personne qui a le droit de valider |
| N3 | L'enseignant saisit une note alors que la présence n'est pas relevée ? | L'élève devient « présent » tout seul. Noter une absence reste un droit à part, comme décidé au lot 1 |
| N4 | Une correction doit-elle être approuvée par une deuxième personne ? F-NOT-008 dit « éventuellement ». | Non : le droit de corriger et le motif suffisent |
| N5 | Qui écrit l'appréciation générale ? Aucune permission n'existe pour les appréciations. | Le titulaire de la classe et le proviseur ; celle d'une matière, l'enseignant de la matière |
| N6 | Longueur d'une appréciation ? | 255 caractères, comme dans la maquette |

L'importation de notes depuis un fichier (F-NOT-001) n'est pas prévue dans ce lot : le document la dit facultative.

## 7. Précisions apportées par le code

- Une dérogation couvre une note oubliée, une note hors barème ou une anomalie signalée non traitée. Une **présence non relevée** bloque toujours la validation : sans elle, on ne sait pas si une note est attendue.
- Une saisie s'enregistre en entier ou pas du tout. Effacer une note la rend manquante.
- Saisir une première valeur demande `notes.saisir`, la changer demande `notes.modifier`.
- Les présences se relèvent encore quand la feuille est soumise, plus quand elle est validée. Un élève noté ne devient absent qu'après effacement de sa note.
- Une correction porte sur un élève présent. Changer une absence demande de déverrouiller la feuille, donc un examen encore ouvert.
- Après une correction, l'auteur de la note est la personne qui corrige ; l'ancien reste dans `corrections_notes`.
- Une épreuve notée ne change plus de barème et n'est plus reportée à une date future.
- Une appréciation s'écrit pour un trimestre commencé, sur une inscription validée.
- Les élèves et les parents n'atteignent aucune note : elles s'ouvriront à la publication (lot 9).
