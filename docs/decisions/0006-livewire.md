# 0006 — Livewire pour l'interactivité

- **Date** : 2026-12-15
- **Statut** : acceptée (décision D2)

## Contexte

Plusieurs écrans des maquettes sont interactifs : saisie des notes en grille avec enregistrement automatique (« Enregistré à 14:32 »), filtres et recherche dans les listes, confirmations avec saisie, sélecteur d'enfant. L'équipe écrit du PHP.

## Options envisagées

1. **Blade + Alpine.js seul** : léger, mais l'enregistrement automatique et la validation demandent d'écrire à la main des routes JSON et leur JavaScript.
2. **Inertia + Vue/React** : très réactif, mais un deuxième langage, une API à maintenir et des contrôles à dupliquer côté client.
3. **Livewire** : composants PHP rendus par le serveur ; chaque action repasse par Laravel (validation, Policies). Alpine.js est inclus pour le comportement purement local (clavier, ouverture de menus).

## Décision

Livewire 4 (installé), réglé en **composants à classe** (`config/livewire.php` : `type => class`, sans emoji dans les noms de fichiers) :
- classes dans `app/Livewire/<Espace>/<Module>/`, vues dans `resources/views/livewire/<espace>/<module>/` ;
- gabarit par défaut `layouts::administration` ; les pages des autres espaces déclarent le leur ;
- Alpine.js vient avec Livewire : **ne pas** l'installer ni l'importer séparément.

## Règles

- Un composant est **mince**, comme un contrôleur : il valide, appelle `$this->authorize()` **dans chaque méthode d'action** (pas seulement au montage : une requête Livewire peut être rejouée), puis appelle une Action de `app/Actions`.
- Les propriétés publiques sont modifiables par le navigateur : jamais d'identifiant de ressource ou de droit qu'on n'a pas revérifié côté serveur. Utiliser `#[Locked]` pour les identifiants.
- Les pages simples sans interaction (bulletin PDF, téléchargement) restent des contrôleurs classiques.
- Tests : `Livewire::test(Composant::class)` dans les tests REC et AUT.

## Conséquences

- Tout reste en PHP ; les Policies et l'audit s'appliquent à chaque action.
- Chaque interaction fait un aller-retour serveur : pour la grille de notes, on enregistre au départ du champ (`wire:model.blur`) et on garde la navigation clavier en Alpine.js, sans appel serveur.
