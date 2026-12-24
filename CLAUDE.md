# CLAUDE.md — Plateforme de résultats scolaires (CS2A)

Plateforme de gestion pédagogique et administrative des résultats scolaires du
**Complexe Scolaire Anne & Albert** : années, classes, élèves, enseignants, examens,
notes, calculs, délibérations, bulletins, publication aux élèves et aux parents.

Réécriture en Laravel de la première version en PHP natif. On en reprend les acquis
(sécurité, journal d'audit, règles des années scolaires), pas le code.

## À lire au début de chaque session

1. `docs/ETAT.md` — décisions en attente et journal (importé ci-dessous).
   `docs/AVANCEMENT.md` — tâches à faire / faites par lot, d'après PD-001 (à lire avant de choisir une tâche).
2. `docs/regles.md` — règles obligatoires (importées ci-dessous).
3. Selon la tâche : `docs/architecture.md` (où va le code), `docs/api.md` (routes et opérations, pour brancher un écran), `DESIGN.md` (interface),
   `docs/specs.md` (index des documents fonctionnels et de leurs identifiants).

@docs/ETAT.md
@docs/regles.md

## Stack

Laravel 13 · PHP 8.3+ · Blade + **Livewire 4** (composants à classe, Alpine.js inclus) · Tailwind CSS 4 + Vite ·
Spatie Permission 8 · PHPUnit 12 · Pint · Laravel Boost.
Base : SQLite en local par défaut, MySQL/MariaDB en production (décision D6 dans `ETAT.md`).

## Commandes

```sh
composer setup          # première installation (dépendances, .env, clé, migrations, build)
composer dev            # serveur + Vite + file d'attente + logs
composer test           # tous les tests
vendor/bin/pint         # formatage (avant chaque commit)
npm run build           # compilation CSS/JS
php artisan route:list  # routes par espace
```

## Façon de travailler

- **Ne rien inventer de fonctionnel.** Une règle absente des documents 01–06 devient une
  ligne dans « Décisions en attente » de `docs/ETAT.md`, et on demande.
- **Citer les références** (`F-…`, `RB-…`, `SEC-…`, `REC-…`, `AUT-…`) dans le code métier,
  les tests et les commits.
- **Avant de coder une fonctionnalité** : retrouver son lot (PD-001), ses exigences, ses
  règles et ses scénarios de test ; écrire les tests REC/AUT concernés.
- **Ne pas créer de page ni de migration métier** tant que le lot 0 n'est pas validé
  (modèle de données, maquettes, permissions).
- **Brancher un écran** : corriger son état (« Démonstration » → « Réel ») dans `docs/guide/` et `docs/api.md`, affichés sur `/documentation`.
- **Fin de session** : mettre à jour `docs/AVANCEMENT.md` (cases, statuts, indicateurs) et `docs/ETAT.md`
  (décisions, journal) avec la commande `/fin-de-session`. Le vault Obsidian lit ces mêmes fichiers.
- Répondre en français.

## Interface

- Gabarits : `layouts/app` → `layouts/espace` → `administration` / `enseignant` ; `layouts/acces` sans menu
  (schéma dans `DESIGN.md` § 6). Une page commence par `x-ui.entete-page`.
- Point d'entrée `/` = choix de l'espace. Menus et espaces : `app/Support/Navigation.php` (une nouvelle page =
  sa route + sa ligne dans `Autorisation/PermissionsPages` + son lien là).
- Pas de `<select>`, `date` ni `datetime-local` natifs : `x-ui.select`, `x-ui.date`, `x-ui.date-heure`, `x-ui.checkbox`,
  `x-ui.radio` (`docs/decisions/0007`). Un champ passe par `x-ui.field`, un tableau par `x-ui.table`.
- Livewire 4 : `wire:model.live.blur` pour prévenir le serveur au départ du champ (`.blur` seul n'envoie rien).
- Données des maquettes : `app/Support/DonneesDemo.php` et `DonneesDemoEnseignant.php`, à supprimer avec les vrais modèles.

## Permissions

Spatie (`HasRoles` sur `User`) pour les rôles et permissions `module.action`, et notre couche
`app/Support/Autorisation` pour les périmètres et délégations. Tout passe par
`Autorisation::peut()` : `$this->authorize('module.action')` dans chaque action, une ligne par page dans
`PermissionsPages`, `@can` et `@page` dans les vues (voir `docs/decisions/0004` et `0009`).

## Laravel Boost

Le bloc de consignes à la fin de ce fichier est **généré** par Boost (`php artisan boost:install --guidelines --skills --mcp`) :
ne pas le modifier à la main, et ne jamais écrire le nom de sa balise d'ouverture dans notre partie
(Boost s'en sert pour savoir où commence son bloc). Les règles du projet (`docs/regles.md`) l'emportent sur ces consignes
génériques en cas de contradiction. Le serveur MCP `laravel-boost` (`.mcp.json`) donne la
documentation de nos versions exactes, le schéma de la base et les routes.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.6. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
