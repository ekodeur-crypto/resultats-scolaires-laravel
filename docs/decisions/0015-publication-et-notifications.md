# 0015 — Publication, consultation et notifications (lot 9)

> **Statut** : acceptée le 24 décembre 2026, avec les réponses U1 à U7 (§ 7).
> Sources : F-PUB-001 à 003, 005, 006, 007, F-COM-001, F-COM-004, F-AUD-005, RB-PUB-001 à 009, RB-COM-001 à 006, RB-ADM-006, RB-PAR-001, CF-001 § 4.2 et 4.4, MP-001 § 3.12 et 3.13.

## 1. L'idée en bref

1. On choisit **quoi** publier (un examen, un trimestre ou l'année) et **pour qui** (une ou plusieurs classes, ou quelques élèves).
2. La plateforme **contrôle** : ce qui bloque et ce qui mérite attention.
3. On publie. L'élève voit ses résultats, le parent ceux de ses enfants associés. Avant, ils ne voient **rien**.
4. Ils reçoivent une notification dans la plateforme, **sans note ni moyenne** dans le texte.
5. Une correction passe par une demande, puis une **nouvelle version** est publiée. L'ancienne reste dans l'historique.

## 2. Tables

```mermaid
erDiagram
    publications ||--|{ publications_classes : "concerne"
    publications_classes ||--|{ resultats_publies : "montre"
    publications_classes ||--|{ operations_publications : "historique"
    calculs ||--o{ publications_classes : "version publiee"
    resultats ||--o{ resultats_publies : "resultat"
    documents |o--o{ resultats_publies : "releve"
    participations_epreuves ||--o{ demandes_corrections : "note a corriger"
    users ||--o{ notifications : "recoit"
    publications_classes |o--o{ notifications : "evenement"
```

| Table | Contenu |
|---|---|
| `publications` | L'acte : examen, trimestre ou année ; rang montré ou non ; décisions montrées ou non ; auteur et date |
| `publications_classes` | Une ligne par classe : version du calcul, classement utilisé, état (publiée, suspendue, retirée) |
| `resultats_publies` | Un élève : son résultat, son relevé, et une copie de ses appréciations et de sa décision au moment de publier |
| `operations_publications` | Publiée, suspendue, reprise, retirée : auteur, date, motif. Jamais modifiée |
| `demandes_corrections` | Note publiée à corriger : valeur proposée, motif, demandeur, réponse, auteur de la réponse |
| `notifications` | Destinataire, événement, élève concerné, canal, état (en attente, envoyée, remise, échouée), date de lecture |

`parametres_notifications` existe déjà : l'école y règle quel événement prévient qui.

### Pourquoi une copie des appréciations et de la décision

Elles peuvent changer après la publication. Sans copie, l'élève verrait un texte que personne n'a publié.

## 3. Ce que voit une famille

Une seule règle : **la dernière publication qui concerne l'élève, pour cet examen, ce trimestre ou cette année**.

- Si elle est suspendue ou retirée, il ne voit rien. Une version plus ancienne ne réapparaît jamais.
- Le parent perd l'accès dès que son association avec l'enfant s'arrête (RB-PAR-001).
- Une notification ne donne aucun droit : l'accès est revérifié quand on ouvre le résultat.

## 4. Contrôle avant publication

| Bloquant | À vérifier |
|---|---|
| Résultats non validés | Élèves sans moyenne |
| Calcul à refaire : une note ou une règle a changé | Aucun classement alors que le rang est demandé |
| Demande de correction ouverte sur une note concernée | Appréciations manquantes |
| Décisions demandées mais pas toutes validées | Élèves ou parents sans compte : ils ne verront rien |

Le contrôle est refait au moment de publier. Plusieurs classes : si une seule est bloquée, rien n'est publié et la plateforme dit laquelle.

## 5. Correction après publication

```mermaid
flowchart LR
    A[Demande avec motif] --> B{Acceptee ?}
    B -- Non --> C[Refus avec motif]
    B -- Oui --> D[Note corrigee]
    D --> E[Nouveau calcul, valide]
    E --> F[Nouveau releve]
    F --> G[Nouvelle publication]
    G --> H[Familles concernees prevenues]
```

Pendant ce temps, l'ancien résultat reste visible. Si l'erreur est grave, on suspend la publication.

## 6. Exemples

| Cas | Résultat |
|---|---|
| Le trimestre 1 est publié pour la 6e A, pas pour la 6e B | Un élève de 6e B voit « pas encore publié » |
| Un parent a un enfant dans chaque classe | Il voit les résultats du premier seulement |
| Un élève met l'identifiant d'un autre dans l'adresse | Refus, sans dire si ce résultat existe |
| Un enseignant essaie de publier | Refus (AUT-003) |
| La note de maths passe de 8 à 12 après publication | L'élève garde l'ancien résultat jusqu'à la nouvelle publication ; les deux versions restent |
| L'envoi d'une notification échoue | La publication reste valable ; la notification est marquée « échouée » |

## 7. Réponses

| # | Question | Réponse |
|---|---|---|
| U1 | Montrer le rang aux élèves et aux parents ? | Choix à chaque publication, « oui » au départ, comme dans la maquette |
| U2 | Suspendre et retirer une publication dès maintenant ? Le plan le prévoit en version 1.1 | Oui, avec motif : sans cela, une erreur publiée ne pourrait pas être cachée |
| U3 | Qui accepte la correction d'une note déjà publiée ? | Une autre personne que le demandeur, qui a le droit de corriger. Le proviseur peut le faire seul |
| U4 | Republier tout seul après une correction ? | Non : une personne republie, après le contrôle |
| U5 | Qui prévenir après une correction ? | Seulement les familles dont le résultat ou le rang affiché a changé |
| U6 | Quels événements préviennent, au départ ? | Résultats publiés, corrigés ou suspendus : élève et parents. L'école peut tout changer |
| U7 | L'élève et le parent téléchargent-ils le relevé publié ? | Oui, en PDF. Le bulletin s'ajoutera quand son modèle existera |

U3 précise la réponse donnée au lot 5 (« pas de deuxième personne pour une correction ») : elle reste vraie tant que la note n'est **pas publiée**.

## 8. Hors de ce lot

- Publication programmée, courriel, SMS et préférences personnelles (version 1.1).
- Bulletin (D25).
- Branchement des écrans : back seulement.

## 9. Précisions apportées par le code

- **Contenu publié** : toute la page lue par la famille est copiée au moment de publier, pas seulement les appréciations et la décision.
- **Relevé** : publier un trimestre ou une année le produit aussi. Un examen seul n'en a pas.
- **Rang non publié** : il disparaît de la page et du relevé téléchargé par la famille.
- **Demande de correction** : elle vise la ligne de l'élève dans l'épreuve, car une note peut manquer. Une publication suspendue compte encore comme publiée.
- **Reprise** : refusée si les résultats ont changé depuis ; il faut publier la nouvelle version.
- **Année clôturée** : on peut encore suspendre, reprendre ou retirer une publication, mais plus en créer.
- **Décision** : ses destinataires se règlent à part (« Décision de progression »), sans envoi au départ.
- **Décision prise sur d'anciens résultats** : signalée, sans bloquer.
- **Échec d'une notification interne** : elle ne peut pas s'enregistrer elle-même ; l'échec est donc noté au journal, avec les résultats concernés.
- **Événements sans envoi pour l'instant** : « Bulletin disponible » (D25) et « Changement administratif », qu'aucun document ne définit (D29).
