# Résultats scolaires — CS2A

Plateforme de gestion pédagogique et administrative des résultats scolaires du
Complexe Scolaire Anne & Albert : années scolaires, organisation pédagogique, élèves,
parents, enseignants, examens, notes, calculs, délibérations, bulletins et publication.

**État : lot 0 (cadrage et socle technique).** Voir [`docs/ETAT.md`](docs/ETAT.md).

## Démarrer

Prérequis : PHP 8.3+, Composer, Node.js.

```sh
composer setup   # dépendances, .env, clé, migrations, compilation
composer dev     # http://localhost:8000
composer test
```

## Documentation

| Fichier | Contenu |
|---|---|
| [`docs/AVANCEMENT.md`](docs/AVANCEMENT.md) | Tâches à faire / faites par lot (d'après PD-001) |
| [`docs/ETAT.md`](docs/ETAT.md) | Décisions en attente, journal |
| [`docs/regles.md`](docs/regles.md) | Règles de développement (obligatoires) |
| [`docs/architecture.md`](docs/architecture.md) | Organisation du code et des espaces |
| [`docs/specs.md`](docs/specs.md) | Documents fonctionnels 01–06 et identifiants |
| [`docs/decisions/`](docs/decisions) | Décisions d'architecture |
| [`DESIGN.md`](DESIGN.md) | Système de design : tokens, composants, accessibilité |
| [`CLAUDE.md`](CLAUDE.md) / [`AGENTS.md`](AGENTS.md) | Consignes pour les agents de code |
