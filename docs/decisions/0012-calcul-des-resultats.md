# 0012 — Calcul des résultats (lot 6)

> **Statut** : acceptée le 24 décembre 2026, avec les réponses R1 à R9 (§ 6).
> Les exemples du § 3 et les réponses R1, R2 et R9 restent à faire relire par le proviseur.
> Sources : F-CAL-001 à 008, RB-CAL-001 à 015, RB-NOT-003 à 006, RB-NOT-013, RB-CFG-002, RB-PED-005, RB-ARC-003.

## 1. Réponses reçues le 24 décembre 2026

| Sujet | Réponse | Où ça se règle |
|---|---|---|
| Absence injustifiée | Compte zéro | Règles de notation |
| Élève non évalué | Compte zéro | Règles de notation |
| Décimales | 3 ou 4 : 3 proposé au départ, modifiable de 0 à 4 | Règles de calcul |
| Arrondi ou troncature | Arrondi, modifiable | Règles de calcul |
| Égalité | Pas de départage : les deux élèves sont premiers | Règles de calcul |
| Calcul exact | `brick/math` | — |

Une note **oubliée** reste différente d'un élève **non évalué** : elle bloque le calcul, elle ne vaut jamais zéro (RB-NOT-004).

## 2. Comment le calcul se fait

1. Chaque note passe sur la base commune : 35/40 devient 17,50/20. La note d'origine reste.
2. Les épreuves d'un même examen donnent **une** note par matière. Une composition en trois épreuves compte donc autant qu'un devoir.
3. Les notes des examens donnent la moyenne de la matière pour le trimestre.
4. Les moyennes des matières et leurs coefficients donnent la moyenne générale.
5. Tout se calcule en fractions exactes. L'arrondi ne sert qu'à l'affichage.

## 3. Cas de référence, à faire valider par l'établissement

| Cas | Calcul | Résultat |
|---|---|---|
| Maths 14 (coef. 4), Français 11 (coef. 3) | (14 × 4 + 11 × 3) ÷ 7 | 12,714 ; tronqué à 4 décimales : 12,7142 |
| Maths 10 et 16 (coef. 4), Français 11 (coef. 3), méthode « par matière » | (13 × 4 + 11 × 3) ÷ 7 | 12,143 |
| Les mêmes, méthode « pondération directe » | (10 × 4 + 16 × 4 + 11 × 3) ÷ 11 | 12,455 |
| Rédaction 12/20 (poids 2) et oral 8/10 (poids 1), puis un devoir à 10 | ((12 × 2 + 16 × 1) ÷ 3 + 10) ÷ 2 | 11,667 |
| Absent sans motif en Maths (coef. 4), 14 en Français (coef. 3) | (0 × 4 + 14 × 3) ÷ 7 | 6,000 |
| Dispensé de Maths, 14 en Français | 14 × 3 ÷ 3 | 14,000 |
| Deux élèves à 15,200 et un à 12,714 | — | 1er, 1er, 3e |

## 4. Rattrapage (D21)

Aucun document ne distingue « dernière note » et « remplacement ». Définition retenue :

| L'élève obtient | Meilleure note | Dernière note | Remplacement |
|---|---|---|---|
| 8 puis 12 | 12 | 12 | 12 |
| 12 puis 8 | 12 | 8 | 8 |
| 8 puis absent sans motif au rattrapage | 8 | 8 | **0** |

« Dernière note » garde la dernière note obtenue. « Remplacement » efface toujours la première, même par une absence.

## 5. Schéma

```mermaid
erDiagram
    examens |o--o{ calculs : source
    periodes |o--o{ calculs : source
    classes_annuelles ||--o{ calculs : concerne
    parametres_calcul ||--o{ calculs : applique
    calculs ||--o{ resultats : produit
    inscriptions ||--o{ resultats : obtient
    resultats ||--o{ sources_resultats : reunit
    resultats ||--o{ resultats_matieres : detaille
    matieres ||--o{ resultats_matieres : porte
    resultats_matieres ||--o{ notes_retenues : explique
    epreuves ||--o{ notes_retenues : fournit
    classements ||--o{ rangs : contient
    resultats ||--o{ rangs : recoit

    calculs {
        string portee
        int version
        string statut
        text motif
    }
    resultats {
        text moyenne_exacte
        decimal moyenne_officielle
        string etat
    }
    resultats_matieres {
        decimal coefficient
        text moyenne_exacte
        decimal moyenne_officielle
    }
    classements {
        string perimetre
        int version
    }
    rangs {
        int rang
    }
```

| Table | Rôle |
|---|---|
| `calculs` | Un calcul d'une classe pour un examen, un trimestre ou l'année. Garde les réglages utilisés. États : provisoire, validé, remplacé |
| `resultats` | La moyenne générale d'un élève : valeur exacte (`89/7`), valeur officielle (`12,714`), état (complet, bloqué, sans note) |
| `resultats_matieres` | La moyenne et le coefficient de chaque matière |
| `notes_retenues` | Chaque épreuve : note d'origine, note convertie, retenue ou non, et pourquoi |
| `sources_resultats` | Les résultats de trimestre qui forment un résultat annuel, avec leur poids |
| `classements` | Un classement par classe, niveau, série ou matière |
| `rangs` | Le rang d'un élève dans un classement |

**Recalcul** (RB-CAL-012) : une correction de note signale les calculs à refaire. Recalculer crée une **nouvelle version** ; l'ancienne reste. Remplacer un calcul validé demande un motif.

## 6. Réponses

| # | Question | Réponse |
|---|---|---|
| R1 | Moyenne générale : par matière, ou pondération directe ? | Par matière. L'autre reste disponible dans les réglages |
| R2 | Après deux premiers ex æquo, le suivant est-il 3e ou 2e ? | 3e (1, 1, 3), modifiable |
| R3 | Absence justifiée et dispense ? | L'épreuve ne compte pas, et son coefficient non plus |
| R4 | Moyenne de l'année ? | Les trois trimestres comptent autant ; poids modifiables |
| R5 | Un élève arrivé au deuxième trimestre ? | Moyenne de l'année sur ses trimestres présents, avec une mention |
| R6 | Le rang se calcule sur la valeur affichée ou exacte ? | Affichée : deux élèves avec la même moyenne ont le même rang |
| R7 | Une matière facultative ? | Elle compte comme les autres si l'élève y a une note |
| R8 | Deux examens d'un trimestre gardent des coefficients différents pour une matière ? | Celui du dernier examen du trimestre |
| R9 | La définition des rattrapages (§ 4) ? | Celle du tableau |

R1 et R2 changent le plus ce que verront les parents.

## 7. Précisions apportées par le code

- **Avant de calculer** : toutes les feuilles de notes sont validées ou verrouillées, et la configuration de chaque examen est validée. Sinon, la liste de ce qui manque s'affiche.
- **Avant de valider** : les examens de la classe sont clos, et aucune note ni règle n'a changé depuis le calcul.
- **Note manquante acceptée** (copie perdue) : elle bloque la moyenne de cet élève seulement. Valider quand même demande un motif.
- **Recalcul** : l'ancienne version reste officielle jusqu'à la validation de la nouvelle, puis passe à « remplacé ».
- **Réglages** : un examen garde ceux de sa création. Un trimestre ou une année prend les réglages en vigueur au moment du calcul, et les garde.
- **Changement de classe** : pour un trimestre, l'élève est compté une fois, dans la classe de son dernier examen, avec toutes ses notes (RB-ELE-007).
- **Année** : elle part des moyennes exactes des trimestres validés, jamais des valeurs affichées.
- **Classement** : seulement sur des résultats validés. Un niveau ou une série attend toutes ses classes, calculées avec les mêmes règles.
- **Départage** : les critères enregistrés sont du texte libre, donc non calculables. Un classement est refusé s'il y en a, au lieu de les ignorer (RB-CAL-014).
- **Accès** : l'enseignant voit les moyennes validées de sa matière, dans ses classes. L'élève et le parent ne voient rien avant la publication (lot 9).
- **Règles de l'école** : `ReglesCalculSeeder` les prépare ; elles ne s'appliquent qu'une fois validées par le proviseur (RB-CFG-004).
