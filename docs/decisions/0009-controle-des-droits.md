# 0009 — Contrôle des droits : pages, actions et périmètres

- **Date** : 2026-12-22
- **Statut** : acceptée (complète la décision 0004 ; tranche D9)

## Contexte

La décision 0004 prévoit un point d'entrée unique, `Autorisation::peut()`. Il fallait le brancher sur les pages, les actions Livewire et les menus, et décider des droits « C » (sous condition) des enseignants dans MP-001.

## Décision

**Un seul chemin.** `can()`, `@can`, `$this->authorize()` et le middleware `can:` passent par `Autorisation::peut()` pour les permissions `module.action`. Le contrôle automatique de Spatie est coupé (`register_permission_check_method`) : il ignorait le statut du compte, les délégations et les périmètres. Le `Gate::before` ajouté n'est pas un passe-droit : il ne répond que pour ces permissions, les méthodes de Policy suivent le chemin habituel.

**Trois niveaux de contrôle :**

| Niveau | Où | Règle |
|---|---|---|
| Page | `PermissionsPages`, lu par le middleware `AccesPage`, le menu et `@page` | Page absente de la liste : refusée |
| Action | `$this->authorize('module.action')` en tête de chaque action | Même si la page est déjà ouverte |
| Donnée | `Autorisation::peut($compte, $permission, $modele)` et `Autorisation::limiter($requete, …)` | Filtre dans la requête SQL (SEC-003) |

Les Policies par modèle viendront avec les vraies données de chaque lot et appelleront `Autorisation::peut()`.

**Périmètres :**

- Proviseur : tout l'établissement.
- Enseignant : ses affectations en cours, et les élèves dont l'inscription est validée dans ces classes.
- Élève : lui seul. Parent : ses enfants dont l'association est active.
- Administrateur délégué, permission individuelle ou délégation : les périmètres enregistrés. **Sans périmètre, aucune donnée** (MP-001 § 4.3) ; les pages s'ouvrent, les listes seront vides.
- Un modèle non prévu dans `Portee` n'est ouvert qu'à la portée « établissement ».

**Enseignants (D9).** Les consultations liées à leurs classes sont données d'office, dans la limite de leurs affectations : `MatricePermissions::CONSULTATIONS_ENSEIGNANT`. Les autres lignes « C » restent à accorder une par une : agir (proposer une décision, générer, exporter, enregistrer une absence, envoyer), consulter les dossiers de délibération, les archives, la configuration ou la liste des enseignants.

## Conséquences

- Nouvelle page : sa route, sa ligne dans `PermissionsPages`, son lien dans `Navigation`. Un test échoue si la ligne manque.
- Restaurer une sauvegarde est « C » même pour le proviseur : personne n'a ce droit d'office.
- Les appréciations n'ont pas de ligne dans MP-001 : elles suivent `notes.saisir`.
- Le gabarit `layouts/delegue` disparaît : l'administrateur délégué utilise l'espace Administration, filtré par ses droits.
