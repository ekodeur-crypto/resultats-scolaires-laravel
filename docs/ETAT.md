# État du projet

> Mémoire de travail du projet. À relire au début de chaque session, à mettre à jour à la fin.
> Dernière mise à jour : 15 décembre 2026.

## Où on en est

**Lot 0 : cadrage et socle technique** (PD-001 § 5.1), en cours.

Le projet remplace la première version en PHP natif (dépôt `resultats_scolaires`), dont on reprend les acquis (sécurité, années scolaires, droits) mais pas le code.

### Fait
- [x] Projet Laravel 13 initialisé (Tailwind 4, Vite).
- [x] Lecture des documents 01 à 06.
- [x] Architecture des dossiers posée (`docs/architecture.md`).
- [x] Règles de développement (`docs/regles.md`) et mémoire (`CLAUDE.md`, ce fichier).
- [x] Fondations du design : tokens, base CSS, `DESIGN.md`, avec la palette, la police (Inter) et les rayons **relevés dans le canevas Claude Design**.
- [x] Spatie Permission installé (rôles et permissions) ; couche périmètres/délégations conçue (`docs/decisions/0004`).
- [x] Laravel Boost installé (MCP + consignes + skills).
- [x] Livewire 4 installé et configuré (composants à classe), vérifié par un test d'essai supprimé ensuite.

### À faire pour terminer le lot 0
- [ ] Trancher les décisions en attente ci-dessous.
- [x] Moodboard et maquettes des parcours (canevas Claude Design, plus de 80 écrans).
- [ ] Obtenir le logo **vectoriel à fond transparent** (SVG ou PDF) auprès de l'école ; l'actuel a un fond blanc.
- [ ] Trancher la bordure des champs (contraste 1,5:1, voir `DESIGN.md` § 7).
- [ ] Modèle de données initial (dossier permanent / inscription annuelle, examens historisés).
- [ ] Liste définitive des permissions techniques (depuis MP-001).
- [ ] Environnement de recette + intégration continue (tests automatiques à chaque push).
- [ ] Estimation de la durée de chaque lot.

## Décisions en attente

| # | Question | Pourquoi c'est bloquant | À trancher avant |
|---|---|---|---|
| D4 | Bibliothèque de calcul décimal exact (ex. `brick/math`) | Pas de float dans les notes (règles § 4) | Lot 5 |
| D5 | Génération PDF des bulletins (DomPDF, Browsershot…) | Mise en page des bulletins | Lot 8 |
| D6 | Base de données de production (MySQL ou MariaDB, version) et hébergement | Contraintes, sauvegardes | Lot 0 |
| D7 | Reprise des données de la première version ? | Scripts d'import | Lot 3 |

Tranchées :
- **D2** : Livewire 4, composants à classe → `docs/decisions/0006`.
- **D1** : un seul établissement, migrable plus tard → `docs/decisions/0003`.
- **D3** : Spatie + couche périmètres et délégations → `docs/decisions/0004`.
- **D8** : Laravel Boost installé → `docs/decisions/0005`.

Points fonctionnels encore ouverts dans les documents : voir PD-001 § 10 (règles de calcul annuel, bulletins, conseils de classe…).

## Journal

Une ligne par session : date, ce qui a été fait, décisions prises.

- **2026-12-15** — Mise en place des fondations : architecture, règles, mémoire, tokens de design. Aucune page ni migration métier.
- **2026-12-15** — Tokens recalés sur le canevas Claude Design (bleu `#1265B5` / `#104895`, Inter, rayons 8/12). D1, D3, D8 tranchées ; Spatie et Boost installés. D2 tranchée : Livewire.
