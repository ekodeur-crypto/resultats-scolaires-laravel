# DESIGN.md — Système de design

Plateforme de résultats scolaires du **Complexe Scolaire Anne & Albert (CS2A)**.

> **Source : le canevas Claude Design** « CSA Anne et Albert · Identité et moodboards » (https://claude.ai/artifact/PQ1JhfLukeADhYjadac5yP) : identité de marque tirée du logo et maquettes de tous les parcours. Les valeurs ci-dessous en sont relevées. Si une maquette et ce fichier divergent, on en discute et on met à jour l'un ou l'autre : on ne laisse pas l'écart.

Fichiers : `resources/css/tokens.css` (valeurs) → `base.css` (éléments HTML) → `components.css` (classes partagées). Décision : [`docs/decisions/0002`](docs/decisions/0002-tokens-de-design-dans-tailwind.md).

---

## 1. Intention

Un outil **officiel et rassurant** : il manipule des notes, des moyennes et des décisions qui comptent pour des familles. Il doit inspirer confiance (sobre, lisible, précis) sans être austère, et porter l'identité de l'école.

| On veut | On évite |
|---|---|
| Lisibilité des chiffres avant tout | Les effets décoratifs (dégradés, ombres lourdes, animations gratuites) |
| Des statuts clairs et toujours libellés | Une information portée par la couleur seule |
| Densité maîtrisée dans l'administration (tableaux de notes) | Des écrans vides ou des cartes géantes pour un seul chiffre |
| Simplicité et grands boutons côté élève/parent (mobile) | Le jargon technique dans les messages |

Deux registres, un seul système :
- **Administration et enseignant** : écran d'ordinateur, tableaux denses, actions nombreuses.
- **Élève et parent** : d'abord le téléphone, peu d'actions, lecture des résultats.

## 2. Couleurs

Palette tirée du logo (sceau bleu et noir). Le bleu rassure, le noir affirme, le blanc laisse respirer. Les vues utilisent les **tokens sémantiques** ; les échelles servent quand aucun sémantique ne convient. Les classes Tailwind lisent des variables CSS : l'établissement pourra changer ses couleurs (F-CFG-001) en redéfinissant `--color-brand-*`, sans recompiler.

### 2.1 Marque (`brand`)

| Token | Valeur | Usage | Contraste |
|---|---|---|---|
| `brand-600` | `#1265B5` | **Actions** : bouton principal, liens, barres de progression, cases cochées | texte blanc 5,9:1 |
| `brand-700` | `#104895` | **Bleu institutionnel** : texte de l'élément actif du menu, avatars, survol | texte blanc 8,8:1 |
| `brand-400` | `#1689D4` | Bleu dynamique : icônes, illustrations | ⚠️ texte blanc 3,8:1 : **jamais de petit texte blanc dessus** |
| `brand-200` | `#DCE8F5` | Bleu pâle : surfaces de mise en avant | — |
| `brand-100` | `#DCEBFA` | Fond de l'élément actif du menu, fond `info` | `brand-700` dessus 7,3:1 |

La marque est **rare** : une action principale par écran, l'élément actif du menu, les liens. Pas de grands aplats de couleur.

### 2.2 Encre (`ink`) et surfaces

| Token sémantique | Valeur | Usage |
|---|---|---|
| `surface` | `#FFFFFF` | Cartes, champs, barre latérale, barre haute |
| `surface-muted` | `#F5F7FA` (`ink-50`) | Fond de page |
| `surface-sunken` | `#EEF1F5` (`ink-100`) | Badge neutre, zones en retrait |
| `line` | `#E5E9EF` (`ink-200`) | Bordures de cartes, séparateurs |
| `line-field` | `#C9D1DC` (`ink-300`) | Bordures des champs de formulaire |
| `text` | `#080808` (`ink-950`) | Texte principal (20:1 sur blanc) |
| `text-muted` | `#454B55` (`ink-700`) | Texte secondaire, libellés (8,8:1) |
| `text-subtle` | `#6B7380` (`ink-500`) | Intitulés de section du menu, chevrons. **Sur blanc seulement** (4,8:1) : sur le fond de page il tombe à 4,46:1, sous le minimum |

### 2.3 États

Toujours utilisés **par paire** : texte foncé sur fond doux (badges en pilule, alertes). Contrastes vérifiés :

| Paire | Sens | Contraste |
|---|---|---|
| `succes` `#197C4A` / `succes-doux` `#E6F4EC` | Validé, publié, actif | 4,6:1 |
| `alerte` `#A95906` / `alerte-doux` `#FDF1E0` | À vérifier, manquant, en attente | 4,6:1 |
| `danger` `#C62828` / `danger-doux` `#FDECEC` | Erreur, refusé, bloquant | 4,9:1 |
| `info` (`brand-700`) / `info-doux` (`brand-100`) | Information, soumis | 7,3:1 |
| neutre : `text-muted` / `surface-sunken` | Dispensé, terminé, non concerné | 7,8:1 |

Les maquettes mettent aussi les états **en texte coloré sans fond** sur blanc (par exemple « 2 notes manquantes » en `alerte`) : c'est valide, ces couleurs dépassent 5:1 sur blanc. Une bordure de champ en `alerte` signale une saisie à vérifier.

### 2.4 Statuts métier → états
Une seule correspondance pour toute l'application (à coder dans les `app/Enums`, méthode de couleur) :

| Domaine | Statut | État |
|---|---|---|
| Note (F-NOT-007) | En saisie | neutre (`ink`) |
| | Soumise au contrôle | `info` |
| | Validée | `succes` |
| | Verrouillée | neutre foncé (`ink-700`) + icône cadenas |
| Note : situation (RB-NOT-005) | Manquante | `alerte` |
| | Absence justifiée / dispense / non évalué | neutre |
| | Absence injustifiée | `danger` |
| Inscription (F-ELE-003) | En préparation / en attente | `alerte` |
| | Validée | `succes` |
| | Annulée / suspendue | `danger` |
| | Terminée | neutre |
| Année scolaire | Courante | `succes` |
| | Non courante | neutre |
| | Clôturée | `alerte` |
| Publication | Préparée | `info` |
| | Publiée | `succes` |
| | Suspendue / retirée | `danger` |

## 3. Typographie

- **Famille** : `Inter` (chargée par Vite, 400 / 500 / 600), repli système.
  L'identité de marque du canevas utilise Plus Jakarta Sans pour ses titres de présentation ; les écrans de l'application, eux, sont tous en Inter.
- **Chiffres** : `font-variant-numeric: tabular-nums` sur les tableaux et la classe `.chiffres` : les colonnes de notes s'alignent.
- L'application est **dense** : la taille courante est 14 px (réglée sur `body`), pas 16.

| Rôle | Classes Tailwind | Taille / interligne |
|---|---|---|
| Titre de page | `text-2xl font-semibold tracking-tight` | 24 / 32 px |
| Titre de carte ou de section | `text-base font-semibold` | 16 / 24 px |
| Texte courant, cellules, boutons | `text-sm` (par défaut) | 14 / 20 px |
| Texte secondaire, légendes | `text-[13px] text-text-muted` | 13 px |
| Badges, intitulés de section du menu | `text-xs font-medium` | 12 px |
| Chiffre mis en avant (tableau de bord) | `text-chiffre` | 32 / 40 px, graisse 600 |

Graisses : 400 texte, 500 libellés et éléments actifs, 600 titres et boutons. Jamais plus de 600.

## 4. Espacements, rayons, ombres

- Espacements : échelle Tailwind (multiples de 4 px). Rythme des maquettes : `p-8` autour du contenu, `gap-6` entre blocs, `gap-4` entre cartes, `p-5` dans une carte.
- Hauteurs : bouton `h-10` (40 px), champ `h-11` (44 px), élément de menu `h-9` (36 px), ligne de liste cliquable `min-h-16` (64 px).
- Rayons : `rounded-md` 8 px (boutons, champs, menu : **par défaut**), `rounded-lg` 12 px (cartes, sections, alertes), `rounded-sm` 6 px (petit bouton intégré à un champ), `rounded-full` (badges, avatars).
- Ombres : **les cartes n'en ont pas**, elles ont une bordure `line`. Seule ombre : `shadow-flotte` pour ce qui flotte (menus, modales).

## 5. Composants (à construire dans `resources/views/components/ui`)

Liste de départ, dans l'ordre où les lots en auront besoin. Aucun n'est encore codé.

| Composant | Variantes | Lot |
|---|---|---|
| `x-ui.button` | primaire, secondaire (contour), discret, danger ; tailles md / sm ; état chargement | 1 |
| `x-ui.field` (label + champ + aide + erreur) | texte, e-mail, mot de passe, date, select, case, nombre | 1 |
| `x-ui.badge` | les 4 états + neutre, toujours avec libellé | 1 |
| `x-ui.alert` | succès, alerte, danger, info ; rôle `status` / `alert` | 1 |
| `x-ui.card` | avec titre, avec actions | 1 |
| `x-ui.table` | en-tête collant, ligne cliquable, colonne de chiffres alignée à droite | 1 |
| `x-ui.empty-state` | message + action | 1 |
| `x-ui.confirm` | confirmation simple, confirmation avec saisie (libellé), avec motif obligatoire | 2 |
| `x-ui.stat` | chiffre clé + libellé + précision | 1 / 10 |
| `x-ui.grille-notes` | saisie au clavier, statut par cellule, anomalies signalées | 5 |
| `x-ui.selecteur-enfant` | changer d'enfant (espace parent, F-PAR-004) | 9 |

Règle : un composant n'utilise **que** des tokens. Une couleur en dur dans une vue ou un composant est refusée en revue.

## 6. Gabarits

| Gabarit | Espace | Structure (d'après les maquettes) |
|---|---|---|
| `layouts.acces` | Connexion, mot de passe oublié, lien expiré | Carte centrée, logo et nom de l'établissement ; version mobile dédiée |
| `layouts.administration` | Proviseur, administrateurs délégués | Barre latérale **blanche** de 240 px (logo, menu groupé : Résultats / Établissement / Administration, utilisateur et « Changer d'espace » en bas), barre haute de 56 px (année en cours), contenu `p-8` |
| `layouts.enseignant` | Enseignant | Même structure, menu réduit à ses classes ; saisie aussi sur mobile |
| `layouts.famille` | Élève, parent | Pensé mobile d'abord (390 px), contenu étroit, sélecteur d'enfant pour le parent |

Élément actif du menu : fond `brand-100`, texte `brand-700`, graisse 500, `aria-current="page"`.

## 7. Accessibilité (non négociable)

- Contraste ≥ 4,5:1 pour tout texte (3:1 au-dessus de 24 px). Chaque nouvelle paire de couleurs est vérifiée avant d'entrer ici.
- ⚠️ **Point à trancher avec la maquette** : la bordure des champs (`#C9D1DC`) n'a que 1,5:1 sur blanc, sous le 3:1 demandé pour les contours de composants. Les champs restent repérables par leur libellé, mais un gris plus foncé serait plus sûr.
- Focus clavier visible partout (anneau `focus`, défini dans `base.css`).
- Vrais éléments HTML : `<button>`, `<a href>`, `<label for>`, `<table>` avec `<th scope>`.
- Cibles tactiles de 44 px minimum dans les espaces élève et parent.
- Mouvements réduits si l'utilisateur le demande (`prefers-reduced-motion`, déjà dans `base.css`).

## 8. Historique

| Date | Changement |
|---|---|
| 2026-12-15 | Fondations : tokens, base, correspondance des statuts. Palette provisoire. |
| 2026-12-15 | Palette, typographie (Inter), rayons, ombres et gabarits relevés dans le canevas Claude Design. |
