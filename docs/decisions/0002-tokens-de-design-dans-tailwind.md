# 0002 — Tokens de design dans le `@theme` de Tailwind 4

- **Date** : 2026-12-15
- **Statut** : acceptée

## Contexte

L'établissement doit pouvoir personnaliser ses couleurs (F-CFG-001). L'interface doit rester cohérente sur quatre espaces et des dizaines d'écrans. Le projet utilise déjà Tailwind CSS 4.

## Décision

- Les tokens (couleurs, typographie, espacements, rayons, ombres) sont déclarés **une seule fois**, en variables CSS, dans `resources/css/tokens.css` via le bloc `@theme` de Tailwind 4. Tailwind en tire automatiquement ses classes (`bg-brand-600`, `text-ink-900`…).
- Deux niveaux : **tokens de base** (échelles de couleurs) et **tokens sémantiques** (`surface`, `ink`, `statut-*`). Les vues utilisent les sémantiques en priorité.
- Les valeurs viennent des maquettes du canevas Claude Design. Les classes Tailwind lisent les variables CSS : l'établissement peut personnaliser ses couleurs en redéfinissant `--color-brand-*` à l'exécution, sans recompiler.
- Pas de fichier JSON de tokens séparé : il faudrait le synchroniser avec le CSS. On en ajoutera un (et sa génération) seulement si un outil externe en a besoin.

## Conséquences

- Une couleur en dur dans une vue est une erreur de revue (`docs/regles.md` § 7).
- `DESIGN.md` documente chaque token et quand l'utiliser.
