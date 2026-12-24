# Architecture

Laravel 13 · PHP 8.3+ · Blade + Livewire 4 · Tailwind CSS 4 (via Vite) · Spatie Permission · base relationnelle (MySQL/MariaDB en production).

Le fonctionnel est décrit dans les documents 01 à 06 (voir [`specs.md`](specs.md)). Ce fichier dit **où va chaque chose dans le code**.

## Principe : Laravel standard, découpé par module métier

On garde l'arborescence Laravel par défaut (les outils, la documentation et les nouveaux arrivants la connaissent). Les 18 modules M01–M18 de la cartographie se retrouvent en **sous-dossiers par module** dans chaque couche, toujours avec le même nom (tableau plus bas).

```
app/
├── Actions/<Module>/        Opérations métier (une classe = une opération)
├── Calcul/                  Moteur de calcul M10 — PHP pur, sans Laravel
├── Enums/                   Statuts métier (inscription, note, décision…)
├── Http/
│   ├── Controllers/<Espace>/  Administration, Enseignant, Eleve, Parent
│   ├── Middleware/
│   └── Requests/<Espace>/     Validation des saisies
├── Livewire/<Espace>/<Module>/  Écrans interactifs (composants à classe)
├── Models/                  Modèles Eloquent (tous ici, conventions Laravel) ; règles communes dans Concerns/
├── Policies/                Autorisation côté serveur de chaque opération
├── Providers/
└── Support/
    ├── Audit/               Journal d'audit M17
    ├── Autorisation/        Périmètres et délégations (au-dessus de Spatie, voir décision 0004)
    ├── Historique/          Anciennes valeurs, versions
    ├── Navigation.php       Espaces proposés et menus de chaque espace (source unique)
    └── DonneesDemo*.php     Données des maquettes (lot 0), à supprimer quand les modèles existent
database/
├── migrations/              Schéma (jamais modifier une migration partagée)
├── factories/  seeders/
resources/
├── css/                     tokens.css → base.css → components.css (voir DESIGN.md)
├── js/
│   ├── app.js               Enregistre les composants Alpine (Alpine est fourni par Livewire)
│   └── composants/          Logique des contrôles maison : selecteur.js, date-heure.js (décision 0007)
└── views/
    ├── layouts/             app → espace → administration / enseignant ; acces (DESIGN.md § 6)
    │   └── parts/           Barre latérale et lien de menu, partagés par la barre fixe et le tiroir mobile
    ├── components/ui/       Composants Blade réutilisables (dont select, date-heure, checkbox, radio)
    ├── espaces/acces/       Pages hors espace : choix de l'espace (puis connexion au lot 1)
    ├── espaces/<espace>/<module>/   Pages non interactives
    ├── livewire/<espace>/<module>/  Vues des composants Livewire
    └── documents/           Bulletins, relevés, PV (export PDF)
routes/
├── web.php                  « / » (choix de l'espace) + un fichier par espace
└── espaces/{administration,enseignant,eleve,parent}.php
tests/
├── Unit/Calcul/             Moteur de calcul + jeu de cas de référence
├── Feature/Recette/         REC-001 à REC-026
└── Feature/Autorisations/   AUT-001 à AUT-015
docs/                        Ce dossier : architecture, règles, état, décisions
└── guide/                   Guides affichés sur /documentation (App\Support\Documentation), avec api.md et restauration.md
```

## Le trajet d'une requête

```
Route (espace)  →  Controller ou composant Livewire (mince)  →  validation
                                       →  Policy (autorisation + périmètre)
                                       →  Action (règle métier, transaction, audit)
                                       →  Vue Blade (composants ui + tokens)
```

- **Controller / composant Livewire** : ne contient pas de règle métier. Un composant Livewire appelle `$this->authorize()` dans chaque action, pas seulement au chargement (décision 0006). Il valide, autorise, appelle une Action, renvoie une vue ou une redirection.
- **Action** : seul endroit où une règle métier s'applique. Elle ouvre la transaction, écrit l'audit et l'historique. Réutilisable depuis une commande Artisan ou un job.
- **Policy** : appelle `Support/Autorisation`. Le masquage d'un bouton dans une vue ne remplace JAMAIS ce contrôle (MP-001 § 8).
- **Calcul** : reçoit des données déjà chargées, renvoie des résultats. Aucun accès base. C'est ce qui permet de le tester seul et de recalculer après correction (PD-001 § 3.2).

## Correspondance modules → code

| Code | Module | Nom dans le code (`<Module>`) | Espace(s) |
|---|---|---|---|
| M01 | Administration générale | `Administration` | Administration |
| M02 | Configuration de l'établissement | `Configuration` | Administration |
| M03 | Années scolaires | `AnneesScolaires` | Administration |
| M04 | Organisation pédagogique | `Pedagogie` | Administration |
| M05 | Élèves | `Eleves` | Administration |
| M06 | Parents et tuteurs | `Parents` | Administration, Parent |
| M07 | Enseignants | `Enseignants` | Administration |
| M08 | Examens | `Examens` | Administration |
| M09 | Évaluations et notes | `Notes` | Enseignant, Administration |
| M10 | Moteur de calcul | `Calcul` (dossier `app/Calcul`) | — |
| M11 | Délibérations | `Deliberations` | Administration |
| M12 | Gestion documentaire | `Documents` | Tous |
| M13 | Publication | `Publication` | Administration |
| M14 | Notifications | `Notifications` | Tous |
| M15 | Tableaux de bord | `Statistiques` | Administration |
| M16 | Archivage | `Archives` | Administration |
| M17 | Journal d'audit | `Audit` (dossier `app/Support/Audit`) | Administration |
| M18 | Sauvegarde | `Sauvegardes` | Administration |

## Les espaces

| Espace | Préfixe d'URL | Nom de route | Utilisateurs |
|---|---|---|---|
| Administration | `/administration` | `administration.*` | Proviseur, administrateurs délégués |
| Enseignant | `/enseignant` | `enseignant.*` | Enseignants |
| Élève | `/eleve` | `eleve.*` | Élèves |
| Parent | `/parent` | `parent.*` | Parents et tuteurs |

**Point d'entrée** : `/` (route `espaces`, `ChoixEspaceController`) affiche le choix de l'espace ; au lot 1, la connexion y redirige. Le menu de chaque espace est défini dans `App\Support\Navigation` et affiché par son gabarit : une nouvelle page = sa route dans `routes/espaces/<espace>.php` + son lien dans `Navigation`.

Le centre documentaire et le centre de pilotage (cartographie § 9) sont des sections de ces espaces, pas des espaces séparés.

## Points structurants à respecter dès le modèle de données

Issus de PD-001 § 3.2 : difficiles à ajouter après coup.

1. **Dossier permanent ≠ inscription annuelle** (`eleves` / `inscriptions`).
2. **Configuration d'examen historisée** : un examen copie ses matières, coefficients, barèmes et règles au moment où il est configuré ; il ne lit pas la configuration générale en direct.
3. **Rien ne s'efface** : statuts, dates de fin, versions. Pas de suppression physique des données scolaires.
4. **Paramètres de calcul conservés avec chaque résultat** (RB-CAL-011, RB-ARC-003).
5. **Un seul établissement** (décision 0003) : pas de `etablissement_id`, mais rien de propre à l'établissement en dur.
