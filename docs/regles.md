# Règles de développement

Elles s'appliquent à toute personne et à tout agent (Claude ou autre) qui modifie ce dépôt. Une règle qui gêne se discute et se change ici ; elle ne se contourne pas.

## 1. Sources de vérité

- Le **quoi** vient des documents 01 à 06 ([`specs.md`](specs.md)). On n'invente pas de règle métier : si un document ne tranche pas, on l'inscrit dans `ETAT.md` (« Décisions en attente ») et on demande.
- Chaque morceau de code métier cite ses références : exigence `F-XXX-NNN`, règle `RB-XXX-NNN`, sécurité `SEC-NNN`. Dans le docblock de l'Action ou de la Policy, et dans le message de commit.
- Les règles institutionnelles (seuils de passage, coefficients réglementaires, mentions… RM-001 § 21) sont des **paramètres**, jamais des constantes dans le code.

## 2. Sécurité et autorisations (MP-001)

- **Refus par défaut** (SEC-001) : une route protégée sans Policy est un bug.
- **Contrôle côté serveur à chaque requête** (SEC-002) via une Policy. Cacher un bouton ne protège rien.
- **Périmètre** (SEC-003) : on ne charge jamais une ressource par son seul identifiant d'URL. La requête est filtrée par le périmètre de l'utilisateur (classe, matière, enfants associés…). Un identifiant modifié à la main doit donner un refus.
- **Élève et parent cloisonnés** : un élève ne voit que lui, un parent que ses enfants associés. Chaque écran de ces espaces a son test AUT.
- **Séparation des responsabilités** (SEC-004) : saisir, contrôler, valider, publier sont quatre permissions distinctes.
- Les exports suivent les mêmes restrictions que la consultation (SEC-010).

## 3. Intégrité et historique (RM-001)

- **Aucune suppression physique** de données scolaires. On change un statut, on pose une date de fin, on crée une nouvelle version.
- Toute opération sensible écrit dans le **journal d'audit** (`app/Support/Audit`) : auteur, date, opération, ressource, ancienne et nouvelle valeur, motif, résultat (RB-AUD-002).
- Un **motif est obligatoire** pour : correction après verrouillage, réouverture d'année, retrait de publication, modification d'une proposition de délibération.
- Une modification de configuration **ne change jamais** un résultat déjà calculé, validé ou publié (RB-CFG-002, RB-PED-005).
- Les opérations qui touchent plusieurs tables se font dans une **transaction**.

## 4. Notes et calculs (le cœur sensible)

- Une **note manquante n'est jamais zéro** (RB-NOT-004). `null` + un statut (`manquante`, `absence_justifiee`, `dispense`…), jamais `0`.
- La note est conservée **dans son barème d'origine** (35/40 reste 35/40) ; la conversion est calculée à côté (RB-NOT-002).
- **Pas de float pour les notes et moyennes.** Stockage en `DECIMAL` ; calculs en décimal exact (bibliothèque à choisir, voir `ETAT.md`). La valeur exacte est conservée ; l'arrondi ou la troncature ne sert qu'à l'affichage officiel (RB-CAL-008 à 011).
- Le moteur `app/Calcul` n'accède ni à la base ni à la requête. Toute règle de calcul a un test unitaire.

## 5. Base de données

- Une évolution du schéma = une **nouvelle migration**. On ne modifie jamais une migration déjà poussée sur `main`.
- Clés étrangères explicites ; contraintes d'unicité en base (pas seulement en validation PHP).
- Noms de tables et colonnes en **français, snake_case, au pluriel pour les tables** (`annees_scolaires`, `inscriptions`, `notes`).

## 6. Code

- **Langue** : le vocabulaire métier est en français (`Eleve`, `Inscription`, `AnneeScolaire`, `ValiderNotes`), sans accents dans les identifiants. Le vocabulaire technique de Laravel reste en anglais (`store`, `update`, `Controller`, `Policy`). Commentaires et messages utilisateur en français.
- Formatage : `vendor/bin/pint` avant chaque commit.
- Contrôleurs et composants Livewire minces ; la règle métier vit dans une Action (voir `architecture.md`).
- Livewire : `$this->authorize()` dans **chaque** méthode d'action ; `#[Locked]` sur les identifiants ; jamais faire confiance à une propriété publique (décision 0006).
- Messages d'erreur compréhensibles par un utilisateur non technicien (CF-001 § 5.4), jamais de trace technique à l'écran.

## 7. Interface

- On n'écrit **aucune couleur, taille ou espacement en dur** dans une vue : uniquement les tokens et composants décrits dans [`../DESIGN.md`](../DESIGN.md).
- Avant de créer un composant, on vérifie qu'il n'existe pas déjà dans `resources/views/components/ui`.
- Accessibilité : vrais `<button>`, `<a href>`, `<label>` ; contraste 4,5:1 ; utilisable au clavier ; les statuts ne se distinguent pas par la couleur seule (toujours un libellé).
- Chaque écran fonctionne sur téléphone (les élèves et parents consultent surtout sur mobile).

## 8. Tests

- Un lot n'est fini que si ses scénarios **REC** et **AUT** passent (PD-001 § 8.1), et ceux des lots précédents aussi.
- Nommage : `tests/Feature/Recette/Rec012SaisieNotesTest.php`, `tests/Feature/Autorisations/Aut005ParentEleveNonAssocieTest.php`.
- Toute correction de bug commence par un test qui reproduit le bug.
- `composer test` doit passer avant chaque commit.

## 9. Git

- Une seule branche de travail à la fois, avec une seule PR vers `main` : pas de nouvelle branche à chaque étape. Jamais de travail direct sur `main`.
- Messages de commit en français, à l'impératif, avec les références : `Ajoute la validation des notes (F-NOT-007, RB-NOT-010)`.
- Pas de secret dans le dépôt (`.env` n'est jamais commité).

## 10. Mémoire du projet

- **Une seule source de suivi : le dépôt.** `docs/AVANCEMENT.md` (tâches par lot, d'après PD-001) et `docs/ETAT.md` (décisions, journal) sont mis à jour **à la fin de chaque session**. On ne tient pas de liste parallèle ailleurs (le vault Obsidian pointe vers ces fichiers).
- Une case n'est cochée que lorsque c'est vrai : exigence → critères d'acceptation vérifiés ; scénario → test qui passe ; lot → conditions PD-001 § 8.1.
- Une décision d'architecture = un fichier dans `docs/decisions/` (on n'en réécrit pas un ancien : on le remplace par un nouveau).
