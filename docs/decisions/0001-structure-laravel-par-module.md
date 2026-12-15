# 0001 — Structure Laravel standard, découpée par module

- **Date** : 2026-12-15
- **Statut** : acceptée

## Contexte

La plateforme compte 18 modules (cartographie M01–M18), 4 espaces utilisateurs et des règles métier nombreuses et sensibles. L'équipe est réduite et découvre Laravel.

## Options envisagées

1. **Modules autonomes** (`app/Modules/Notes/{Models,Http,Policies…}`) : bonne isolation, mais s'éloigne des conventions Laravel (découverte automatique des Policies, factories, outils, documentation).
2. **Laravel standard, sous-dossiers par module dans chaque couche** : conventions intactes, chaque module garde le même nom partout.

## Décision

Option 2. Les modèles restent dans `app/Models`, les Policies dans `app/Policies` ; la logique métier va dans `app/Actions/<Module>`. Trois exceptions, justifiées :
- `app/Calcul` : moteur de calcul isolé, sans Laravel, pour être testé seul (PD-001 § 3.2) ;
- `app/Support/{Audit,Autorisation,Historique}` : services transversaux utilisés par tous les modules ;
- contrôleurs, requêtes, routes et vues rangés **par espace** (administration, enseignant, élève, parent), parce que c'est l'espace qui détermine le gabarit, le menu et le cloisonnement.

## Conséquences

- Un nouveau venu trouve le code là où Laravel le place.
- La correspondance module → dossier est tenue à jour dans `docs/architecture.md`.
- Si un module grossit trop, on pourra l'extraire plus tard sans changer les autres.
