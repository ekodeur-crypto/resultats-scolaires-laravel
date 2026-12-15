# 0005 — Laravel Boost pour les agents de code

- **Date** : 2026-12-15
- **Statut** : acceptée (décision D8)

## Décision

`laravel/boost` est installé en dépendance de développement. Il apporte :
- un serveur MCP (`php artisan boost:mcp`, déclaré dans `.mcp.json`) qui donne aux agents l'accès à la documentation Laravel de nos versions exactes, au schéma de la base, aux routes et aux logs ;
- des consignes Laravel générées automatiquement à la fin de `CLAUDE.md` et `AGENTS.md` ;
- des *skills* (bonnes pratiques Laravel, tests, Tailwind) dans `.claude/skills`, `.agents/skills`…

## Règles

- Notre contenu de `CLAUDE.md` / `AGENTS.md` reste **au-dessus** du bloc Boost. On ne modifie pas le bloc à la main : `php artisan boost:install --guidelines --skills --mcp --no-interaction` le régénère sans toucher à notre partie.
- **Piège** : Boost repère le début de son bloc par le nom de sa balise. Écrire ce nom dans notre partie lui fait couper notre texte à cet endroit (constaté le 15/12).
- En cas de contradiction, **les règles du projet (`docs/regles.md`) l'emportent** sur les consignes génériques de Boost.
- Après l'ajout ou la mise à jour d'un paquet : relancer la commande ci-dessus (elle ajoute les consignes du paquet, comme pour Livewire).
