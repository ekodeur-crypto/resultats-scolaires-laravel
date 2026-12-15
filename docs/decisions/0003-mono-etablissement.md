# 0003 — Un seul établissement, migrable vers plusieurs

- **Date** : 2026-12-15
- **Statut** : acceptée (décision D1)

## Contexte

La plateforme sert aujourd'hui le seul Complexe Scolaire Anne & Albert. Un usage par plusieurs établissements est possible plus tard, sans être prévu (PD-001 § 10).

## Décision

- **Pas de colonne `etablissement_id`** dans les tables. Une seule base = un seul établissement.
- Les informations de l'établissement (nom, logo, couleurs, coordonnées, paramètres) vivent dans la **configuration en base** (module M02), jamais en dur dans le code ni dans les vues.
- Spatie Permission reste avec `teams => false`.

## Pour passer à plusieurs établissements plus tard

1. Migration qui ajoute `etablissement_id` aux tables racines (années, utilisateurs, configuration…) avec l'établissement actuel en valeur par défaut.
2. Un *global scope* Eloquent qui filtre par l'établissement de l'utilisateur connecté.
3. Activer les *teams* de Spatie (`teams => true`) avec l'établissement comme équipe.

Alternative : une base par établissement (aucun changement de code, seulement de l'hébergement). Le choix se fera le jour venu.

## Conséquences

- Schéma plus simple et requêtes plus lisibles dès maintenant.
- Règle pour rester migrable : aucune donnée propre à l'établissement en dur, et des requêtes qui passent par les modèles Eloquent (là où un scope pourra s'ajouter).
