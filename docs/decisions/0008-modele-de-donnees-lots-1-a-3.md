# 0008 — Modèle de données des lots 1 à 3

- **Date** : 2026-12-22
- **Statut** : acceptée (MCD, document 09 du Drive ; hypothèses H1 à H9 et valeurs Q1 à Q7 retenues)

## Contexte

Le document « 09 – Modèle conceptuel de données (MCD) » et ses diagrammes UML décrivent les classes des lots 1 à 3. Il fallait les traduire en tables et en modèles, et trancher là où les deux fichiers ne disent pas la même chose.

## Décision

Une classe UML = une table et un modèle Eloquent. Les règles qui peuvent l'être sont **garanties par la base**, les autres par le modèle.

| Règle | Garantie par |
|---|---|
| Une seule année courante, version de paramètres courante, version de profil appliquée, association active par couple | Colonne calculée `verrou_*` (NULL sauf pour la ligne concernée) + index unique |
| Classe et année concordantes (inscription, affectation, matière enseignée) | Clé étrangère composée `(classe_annuelle_id, annee_scolaire_id)` |
| Rien ne se supprime | Clés en `RESTRICT` + trait `NonSupprimable` |
| Journaux en lecture seule, paramètres validés figés | Traits `LectureSeule` et `FigeApresValidation` |
| Un porteur et une cible par périmètre, coefficient positif, contexte d'une matière, motif de clôture | Contrôle à l'enregistrement du modèle |

Les contrôles du modèle ne voient pas les requêtes de masse (`Model::query()->update()`, `DB::table()`) : une Action passe toujours par le modèle.

### Là où le code précise ou corrige le MCD

- **Inscription annulée** : le MCD demande une seule inscription par élève et par année, et « annulée » est un état final. Une annulation par erreur aurait bloqué l'élève toute l'année. L'unicité ignore donc les inscriptions annulées.
- **`classes_annuelles`** porte `niveau_id` et `serie_id` : le document 09 les annonce, le diagramme les oublie.
- **`operations_annees`** porte `user_id` (auteur), annoncé par le 09 et absent du diagramme. Le motif est exigé pour clôturer ou rouvrir, pas pour activer (diagramme d'états).
- **Version appliquée d'un profil** : déduite du statut, sans clé étrangère en double dans `profils_administratifs`.
- **`ParentEleve`** : `Parent` est un mot réservé de PHP. La table reste `parents`.
- **Périmètre « examen »** : refusé jusqu'au lot 4, qui créera la table.

### Permissions

`App\Support\Autorisation\MatricePermissions` contient les 141 permissions `module.action`, une par ligne de MP-001 § 3. `RolesEtPermissionsSeeder` crée les cinq rôles de référence avec les seuls droits A et P ; un droit C (« sous condition ») n'est jamais donné d'office. Les trois opérations interdites à tous n'ont pas de permission.

Conséquence sur la décision 0004 : le proviseur ne reçoit pas `sauvegardes.restaurer` (C dans la matrice), ni les permissions personnelles des élèves et des parents (N).

## Conséquences

- Les opérations du diagramme qui changent un état (`valider()`, `cloturer()`, `appliquer()`…) sont des **Actions** des lots 1 à 3 : elles demandent droits, transaction et audit.
- Les énumérations `Statut*` correspondent aux tables. Les `Etat*` des maquettes disparaîtront avec les données de démonstration.
- Schéma vérifié sur SQLite, MariaDB 11.8 et MySQL 8.0.
