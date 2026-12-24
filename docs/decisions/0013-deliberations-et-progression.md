# 0013 — Délibérations et progression (lot 7)

> **Statut** : acceptée le 24 décembre 2026, avec les réponses P1 à P4 (§ 6).
> Demande du 24 décembre 2026 : **aucune règle de passage dans le code, tout se configure sur la plateforme.**
> Sources : F-DEL-001 à 003, 005, 006, F-ELE-004, F-ELE-005, RB-DEL-001 à 008, RB-ELE-005, RB-ELE-006, RB-ANN-004, RB-CFG-002, MP-001 (délibérations).

## 1. L'idée en bref

1. L'école crée ses **décisions** : « Admis », « Redoublant », « Passage conditionnel », « Orientation »… avec ses propres mots.
2. Elle écrit ses **règles** : « si telles conditions sont vraies, proposer telle décision ».
3. Elle indique son **parcours** : après la 6e vient la 5e ; après la 2nde C vient la 1ère C ou D.
4. Le proviseur **valide** cette configuration. Elle devient une version figée ; la changer crée une nouvelle version.
5. En fin d'année, la plateforme **propose** une décision par élève et explique pourquoi. Le proviseur **décide**.
6. Les décisions validées servent à **préparer** les inscriptions de l'année suivante.

## 2. Ce que l'école configure

| Élément | Réglable | Exemple |
|---|---|---|
| Décisions | Nom, ordre, effet, justification obligatoire ou non, active ou non | « Admis avec félicitations », effet : passe au niveau suivant |
| Règles | Niveau et série concernés, ordre, conditions, décision proposée | Voir § 3 |
| Seuils | Toutes les valeurs, avec deux décimales | 10 ; 9,50 ; 3 matières |
| Parcours | Un ou plusieurs niveaux et séries possibles après chaque niveau, ou fin de scolarité | 2nde C → 1ère C, 1ère D |
| Valeur comparée | Moyenne affichée ou moyenne exacte | Affichée |

La règle la plus précise gagne : niveau et série, puis niveau, puis toute l'école. C'est le même principe que les coefficients.

### Ce qui reste dans le code

La plateforme doit savoir **mesurer** une condition et **agir** après une décision. Ces deux listes sont donc fixes, mais aucune ne contient de seuil ni de règle. En ajouter une demande un développement.

| Conditions mesurables | Effets possibles d'une décision |
|---|---|
| Moyenne de l'année | Passe au niveau suivant |
| Moyenne d'un trimestre | Reste au même niveau |
| Moyenne d'une matière choisie | Va vers un niveau ou une série à choisir (orientation) |
| Nombre de matières sous une moyenne choisie | Quitte l'établissement |
| Rang dans la classe | Rien pour l'instant (ajourné, à revoir) |
| Nombre d'absences injustifiées aux épreuves | |
| Nombre de fois où l'élève a déjà fait ce niveau | |
| Année incomplète (arrivé en cours d'année) | |

Chaque condition se compare avec : au moins, plus que, au plus, moins que, égal à.

## 3. Exemple de configuration

**Ces valeurs sont inventées pour l'exemple.** Elles ne seront pas installées : la plateforme démarre sans règle.

| Ordre | Pour | Si | Proposer |
|---|---|---|---|
| 1 | Toute l'école | Moyenne de l'année au moins 10 | Admis |
| 2 | Toute l'école | Moyenne au moins 9 **et** au plus 2 matières sous 8 | Passage conditionnel |
| 3 | Toute l'école | Moyenne moins de 9 | Redoublant |

- Les règles se lisent dans l'ordre : **la première qui est vraie gagne**.
- Dans une règle, toutes les conditions doivent être vraies. Pour dire « ou », on écrit deux règles.
- Aucune règle vraie : **pas de proposition**, le proviseur décide seul. Avec l'exemple : 9,40 de moyenne et 4 matières sous 8.
- Un élève sans moyenne (note manquante) n'a jamais de proposition.
- Avant de valider la configuration, on peut l'**essayer** sur des résultats existants, sans rien enregistrer.

## 4. Schéma

```mermaid
erDiagram
    versions_progression ||--o{ regles_progression : contient
    versions_progression ||--o{ parcours_niveaux : contient
    regles_progression ||--o{ conditions_progression : exige
    types_decisions ||--o{ regles_progression : propose
    niveaux |o--o{ regles_progression : limite
    niveaux ||--o{ parcours_niveaux : precede
    versions_progression ||--o{ deliberations : applique
    classes_annuelles ||--o{ deliberations : concerne
    calculs ||--o{ deliberations : fonde
    deliberations ||--o{ decisions : regroupe
    resultats ||--o{ decisions : justifie
    types_decisions |o--o{ decisions : qualifie
    decisions ||--o{ operations_decisions : retrace
    decisions |o--o{ inscriptions : prepare

    types_decisions {
        string libelle
        string effet
        boolean justification_obligatoire
        boolean active
    }
    regles_progression {
        int ordre
    }
    conditions_progression {
        string mesure
        string comparaison
        decimal valeur
    }
    decisions {
        json explication
        text motif
        string statut
    }
```

| Table | Rôle |
|---|---|
| `types_decisions` | Les décisions de l'école. Une décision déjà utilisée se désactive, elle ne s'efface pas |
| `versions_progression` | Une version complète des règles et du parcours : préparée, puis validée et figée |
| `regles_progression` | Une règle : pour qui, dans quel ordre, quelle décision |
| `conditions_progression` | Une condition : mesure, comparaison, valeur, et la matière ou le trimestre si besoin |
| `parcours_niveaux` | Les niveaux et séries possibles après un niveau |
| `deliberations` | Une classe, son calcul annuel validé et la version des règles utilisée |
| `decisions` | Un élève : proposition, règle appliquée, valeurs mesurées, décision finale, auteur, date, motif, niveau visé |
| `operations_decisions` | Toutes les étapes : proposée, modifiée, à réexaminer, validée |

`inscriptions` reçoit un lien vers la décision qui l'a préparée.

## 5. Déroulement

1. **Préparer** : possible quand le calcul annuel de la classe est validé et à jour (RB-DEL-001).
2. **Proposer** : la plateforme applique les règles. Une personne autorisée peut proposer autre chose, avec un motif.
3. **Décider** : le proviseur confirme, modifie, refuse ou demande un réexamen. Toute modification demande un motif (RB-DEL-005).
4. **Valider** : la décision devient définitive. MP-001 réserve ce droit au proviseur.
5. **Préparer les inscriptions** : passage ou redoublement, dans l'année suivante, « en préparation ». L'ancienne inscription et ses résultats ne changent pas (RB-DEL-008).

Changer les règles ne modifie **jamais** une décision déjà validée (RB-CFG-002).

Hors de ce lot : le conseil de classe (F-DEL-004), prévu en version 1.1. L'historique garde déjà séparées une proposition et la décision finale.

## 6. Réponses

Elles portent sur le fonctionnement. Les seuils se saisiront sur la plateforme.

| # | Question | Réponse |
|---|---|---|
| P1 | Délibérer chaque trimestre, ou seulement en fin d'année ? | Fin d'année : c'est la seule qui fait passer ou redoubler |
| P2 | Qui choisit la classe de l'année suivante (5e A ou 5e B) ? | Une personne, en complétant l'inscription préparée. La plateforme ne remplit que le niveau |
| P3 | Changer une décision déjà validée ? | Oui, avec un motif, tant que la nouvelle inscription n'est pas validée |
| P4 | Plusieurs niveaux ou séries possibles après un niveau ? | Le proviseur en choisit un au moment de décider |

## 7. Précisions apportées par le code

- **Règle la plus précise** : si un niveau a ses propres règles, elles remplacent celles de l'école pour ce niveau. Elles ne s'ajoutent pas.
- **Règle sans condition** : toujours vraie. Placée en dernier, elle sert de « sinon ».
- **Mesure inconnue** (matière non suivie, trimestre absent) : la condition n'est jamais vraie.
- **Absences** : toutes les épreuves manquées sans motif comptent, même rattrapées.
- **Niveau déjà fait** : seules les années enregistrées dans la plateforme comptent.
- **Rang** : le classement annuel de la classe doit être généré avant.
- **Motif** : obligatoire pour s'écarter de la proposition de la plateforme ou de celle d'une personne, et pour les décisions que l'école marque ainsi.
- **Décision déjà utilisée** : son nom et son effet ne changent plus. On la désactive et on en crée une autre.
- **Refaire la préparation** : les propositions se recalculent, les décisions validées et les choix déjà faits restent. Le dossier signale une décision dont les résultats ont été refaits.
- **Valider une classe** : tout ou rien. Un réexamen demandé doit d'abord recevoir une décision.
- **Changer une décision validée** : l'inscription préparée s'annule, puis on en prépare une nouvelle.
- **Fin de scolarité, départ, attente** : aucune inscription préparée. Une décision « départ » n'enregistre pas le départ lui-même (F-ELE-008).
- **Droit de configurer** : `configuration.modifier_parametres`, sur tout l'établissement. MP-001 n'a pas de permission propre aux règles de passage.
