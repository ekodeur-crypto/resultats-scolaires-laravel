# État du projet

> Mémoire de travail du projet. À relire au début de chaque session, à mettre à jour à la fin.
> Dernière mise à jour : 16 décembre 2026.

## Où on en est

**Lot 0 : cadrage et socle technique** (PD-001 § 5.1), en cours.

Le projet remplace la première version en PHP natif (dépôt `resultats_scolaires`), dont on reprend les acquis (sécurité, années scolaires, droits) mais pas le code.

La liste détaillée des tâches (lots, exigences, scénarios, jalons) est dans **[`AVANCEMENT.md`](AVANCEMENT.md)**.
Ce fichier-ci garde les **décisions** et le **journal**.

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
- Contrôles de formulaire maison (pas de `<select>` ni `datetime-local` natifs) → `docs/decisions/0007`.

Points fonctionnels encore ouverts dans les documents : voir PD-001 § 10 (règles de calcul annuel, bulletins, conseils de classe…).

## Journal

Une ligne par session : date, ce qui a été fait, décisions prises.

- **2026-12-15** — Mise en place des fondations : architecture, règles, mémoire, tokens de design. Aucune page ni migration métier.
- **2026-12-15** — Tokens recalés sur le canevas Claude Design (bleu `#1265B5` / `#104895`, Inter, rayons 8/12). D1, D3, D8 tranchées ; Spatie et Boost installés. D2 tranchée : Livewire.
- **2026-12-16** — Gabarits restructurés d'après le canevas (`layouts/app` → `espace` → administration / enseignant ; `acces`), menus centralisés dans `App\Support\Navigation`, choix de l'espace sur `/` (maquette 2). Composants ui : entete-page, select, date-heure, checkbox, radio, input, dialogue. Décision 0007. Branche `lot-0/gabarits`. Toujours sans auth ni Policy (SEC-001, SEC-002 : lot 1).
- **2026-12-20** — Écrans d'accès d'après le canevas « Refonte des écrans » : connexion, mot de passe oublié, lien envoyé (gabarit `layouts/connexion`, contrôleurs `ConnexionController` et `MotDePasseOublieController`, icônes eye / eye-off / mail). Maquettes seulement : aucune authentification ni e-mail réel (lot 1). Écrans 5 (nouveau mot de passe) et 6 (lien expiré) du canevas pas encore codés. Branche `lot-0/ecrans-acces`.
