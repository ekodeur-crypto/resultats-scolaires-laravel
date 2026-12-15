# Documents de référence

Les spécifications fonctionnelles vivent dans le dossier Google Drive du projet :
https://drive.google.com/drive/folders/16sKAQGlQOZs6HlsCWK5FKLlam6Im8gm0

Elles ne sont **pas recopiées** ici (une seule source, pas de versions divergentes). Ce fichier sert d'index et de lexique des identifiants.

| N° | Document | Référence | À lire pour… |
|---|---|---|---|
| 01 | Étude fonctionnelle générale | — | Vision, périmètre, acteurs, processus |
| 02 | Cartographie fonctionnelle | — | Modules M01–M18, dépendances, flux, espaces |
| 03 | Cahier des charges fonctionnel détaillé | CF-001 | Exigences `F-XXX-NNN`, priorités, scénarios `REC-001` à `REC-026` |
| 04 | Référentiel des règles métier | RM-001 | Règles `RB-XXX-NNN` |
| 05 | Matrice des rôles et permissions | MP-001 | Matrice par opération, règles `SEC-001` à `SEC-010`, scénarios `AUT-001` à `AUT-015` |
| 06 | Plan de développement | PD-001 | Lots 0 à 12, jalons, critères de fin de lot |

## Lexique des identifiants

| Préfixe | Signification | Exemple |
|---|---|---|
| `M01`…`M18` | Module fonctionnel | M09 = Évaluations et notes |
| `F-<DOM>-NNN` | Exigence fonctionnelle (CF-001) | F-NOT-004 = situations particulières |
| `RB-<DOM>-NNN` | Règle métier (RM-001) | RB-NOT-004 = une note manquante n'est jamais zéro |
| `SEC-NNN` | Règle de sécurité (MP-001 § 6) | SEC-003 = cloisonnement des données |
| `REC-NNN` | Scénario de recette fonctionnelle (CF-001 § 6) | REC-021 = un élève ne voit que ses résultats |
| `AUT-NNN` | Scénario de contrôle des permissions (MP-001 § 7) | AUT-005 = un parent ne voit pas un élève non associé |
| `ROLE-00N` | Profil de référence (MP-001 § 1.2) | ROLE-001 = Proviseur |
| `P-<ACTION>` | Catégorie de permission (MP-001 § 2.2) | P-PUBLISH |
| `Lot N` / `JN` | Lot et jalon du plan (PD-001) | Lot 6 = moteur de calcul, J3 = premier examen calculé |

Domaines : ADM administration, CFG configuration, ANN années, PED pédagogie, ELE élèves, PAR parents, ENS enseignants, EXA examens, NOT notes, CAL calculs, DEL délibérations, DOC documents, PUB publication, COM notifications, STA statistiques, ARC archives, AUD audit, SAU sauvegardes.

## Les cinq profils (MP-001)

| Code | Profil | En résumé |
|---|---|---|
| ROLE-001 | Proviseur | Autorité principale, tous les droits, décisions finales |
| ROLE-002 | Administrateur délégué | Droits accordés un par un (profils modèles : censeur, secrétaire…) |
| ROLE-003 | Enseignant | Limité à ses affectations (classe × matière × année) |
| ROLE-004 | Élève | Ses propres données uniquement |
| ROLE-005 | Parent / tuteur | Les élèves qui lui sont associés uniquement |

Autorisation effective = compte actif **et** permission **et** ressource dans le périmètre (MP-001 § 2.1).
