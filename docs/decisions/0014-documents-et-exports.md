# 0014 — Documents et exports (lot 8)

> **Statut** : acceptée le 24 décembre 2026 pour les outils (D5). Les choix du § 5 restent à confirmer.
> Le **bulletin** (F-DOC-001, REC-019) est en attente du modèle de l'école.
> Sources : F-DOC-002, F-DOC-003, F-DOC-005, RB-DOC-001 à 007, SEC-010, AUT-012.

## 1. Outils

| Besoin | Outil | Pourquoi |
|---|---|---|
| PDF | `dompdf/dompdf` | PHP seul : rien à installer sur le serveur, donc compatible avec un hébergement simple (D6 n'est pas tranchée) |
| Excel | `phpoffice/phpspreadsheet` | Accepte PHP 8.3, contrairement à OpenSpout 5 |

Limite connue : dompdf ne lit ni Tailwind, ni flex, ni grid. Les documents ont leur propre style, dans `resources/views/documents`.

## 2. Relevé de notes : un document officiel

- Il part d'un calcul **validé et à jour** ; sinon, il est refusé.
- Son contenu est **figé** dans la table `documents`. Le PDF se refait à partir de ce contenu, jamais des notes du moment.
- Si rien n'a changé, la plateforme rend le relevé existant. Sinon, elle ajoute une **nouvelle version**, qui indique la date de celle qu'elle remplace.
- Une empreinte signale un contenu modifié directement dans la base : ce relevé ne se télécharge plus.
- L'école règle l'intitulé, le signataire et les mentions (`modeles_documents`). Un ancien relevé garde les siens.
- Le rang apparaît si un classement général de la classe existe pour ces mêmes résultats.

## 3. Listes : des exports du moment

| Liste | Droit d'exporter | Droit de lire aussi exigé |
|---|---|---|
| Élèves d'une classe | `documents.generer_listes` | `eleves.consulter` |
| Notes par classe ou par matière | `documents.generer_listes` | `notes.consulter` (un enseignant n'a que ses matières) |
| Classement | `documents.generer_listes` | `resultats.consulter_classements` |
| État récapitulatif | `resultats.exporter` | `resultats.consulter` |

Elles ne sont pas conservées ; chaque export est inscrit au journal. Une note non validée n'apparaît pas : la liste l'annonce.

## 4. Sécurité

- Les PDF ne chargent rien d'extérieur et n'exécutent aucun script.
- Dans Excel, un texte reste un texte : un nom qui commence par « = » ne devient pas une formule.
- L'élève et le parent n'ont aucun document avant la publication (lot 9).

## 5. Choix à confirmer

1. Le relevé montre chaque note, y compris celles qui ne comptent pas, avec la mention « ne compte pas ».
2. Un relevé reste possible pour une année clôturée.
3. 30 relevés au plus par fichier PDF. Mesuré avec 12 matières : 30 relevés demandent 108 Mo, 60 en demandent 166, et beaucoup d'hébergements s'arrêtent à 128 Mo.
