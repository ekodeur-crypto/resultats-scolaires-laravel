# 0004 — Permissions : Spatie + une couche « périmètres et délégations »

- **Date** : 2026-12-15
- **Statut** : acceptée (décision D3) — la structure est posée, le code viendra au lot 1

## Contexte

MP-001 définit une autorisation à trois conditions (§ 2.1) : **compte actif** ET **permission** ET **ressource dans le périmètre**. Les périmètres sont multiples (année, niveau, série, classe, matière, examen, élève, association parentale) et les délégations expirent.

`spatie/laravel-permission` gère très bien les rôles et les permissions, mais pas les périmètres : ses *teams* ne filtrent que sur une seule dimension.

## Décision

**Spatie pour le « quoi »** (installé, version 8, config `config/permission.php`, trait `HasRoles` sur `User`) :
- **Rôles** = les profils : `proviseur`, `administrateur_delegue`, `enseignant`, `eleve`, `parent`, plus les profils modèles d'administrateur délégué (censeur, secrétaire…) que le proviseur pourra créer.
- **Permissions** = `module.action`, tirées de la matrice MP-001 : `notes.saisir`, `notes.valider`, `publications.publier`, `annees.cloturer`… La liste exacte est un livrable du lot 0.
- Le proviseur reçoit **toutes les permissions explicitement** (seeder). On n'utilise **pas** `Gate::before` pour lui donner un passe-droit : il contournerait aussi le contrôle « compte actif » et les règles métier écrites dans les Policies (note verrouillée, année clôturée…).

**Notre couche pour le « sur quoi »**, dans `app/Support/Autorisation` (tables créées au lot 1) :

| Table | Rôle | Référence |
|---|---|---|
| `affectations` | Enseignant × classe × matière × année, avec dates | F-ENS-002 |
| `associations_parentales` | Parent × élève, statut, dates | F-PAR-002 |
| `perimetres` | Restreint une permission d'un administrateur délégué à une année, un niveau, une classe… | MP-001 § 3 |
| `delegations` | Délégant, délégataire, permissions, périmètre, début, **fin**, motif, révocation | MP-001 § 4, RB-ADM |

Un seul point d'entrée, appelé par **toutes** les Policies :

```php
Autorisation::peut(User $user, string $permission, ?Model $ressource = null): bool
// = compte actif
//   ∧ (permission Spatie ∨ délégation active non expirée)
//   ∧ (ressource null ∨ ressource dans le périmètre de l'utilisateur)
```

Et pour les listes, des *scopes* Eloquent qui filtrent **dans la requête SQL** (SEC-003) : `Note::visiblesPar($user)`, `Eleve::visiblesPar($user)`… Jamais de chargement complet suivi d'un tri en PHP.

L'expiration d'une délégation se vérifie **au moment du contrôle** (comparaison de dates), pas par une tâche planifiée : une délégation expirée ne donne plus rien, même si la tâche n'a pas tourné.

## Conséquences

- Les tests AUT-001 à AUT-015 testent `Autorisation::peut` et les Policies, pas seulement l'affichage.
- Toute modification de rôle, permission, périmètre ou délégation est écrite au journal d'audit (RB-AUD).
- Si l'on passe un jour à plusieurs établissements, les *teams* Spatie serviront à ça (voir 0003).
