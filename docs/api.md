# Guide du backend

Pour brancher les écrans : les adresses de la plateforme, puis chaque opération avec ses données, son droit et ses refus.

> **Il n'y a pas d'API REST.** La plateforme sert des pages web (Blade et Livewire). Une application mobile ou un autre
> logiciel demanderait un travail à part : authentification par jeton, versions, limites d'usage.

Ce guide suit le code : le test `tests/Feature/DocumentationTest.php` échoue si une route ou une opération y manque. En cas
de doute, le docblock de la classe fait foi.

## 1. Appeler une opération

Une opération est une classe de `app/Actions`, avec une seule méthode : `executer()`. Le premier paramètre est toujours le
compte qui agit (`$auteur`), sauf pour la connexion et le choix de son mot de passe.

```php
public function enregistrer(SaisirNotes $saisir): void
{
    $feuille = Autorisation::limiter(EpreuveClasse::query(), auth()->user(), 'notes.saisir')->findOrFail($this->feuilleId);
    $this->authorize('notes.saisir', $feuille);

    $saisir->executer(auth()->user(), $feuille, $this->notes);

    session()->flash('statut', 'Notes enregistrées.');
}
```

- L'opération contrôle le droit, valide les données, écrit dans une transaction et remplit le journal. L'écran ne refait rien
  de cela, mais garde son `$this->authorize()` (règles § 6).
- **Exception : `CreerCompte`, `ModifierCompte`, `ChangerStatutCompte` et `ReinitialiserAcces` ne contrôlent pas le droit.**
  L'écran doit le faire avant, comme `FicheUtilisateur`.
- Un identifiant reçu du navigateur se relit toujours dans le périmètre du compte, avec `Autorisation::limiter()` (SEC-003).
- Une note, un coefficient ou une moyenne se donne **en texte** (`'14,5'` ou `'14.5'`), jamais en `float`. Une date s'écrit
  `AAAA-MM-JJ`, une heure `HH:MM`.

## 2. Refus

| Ce qui arrive | Sens | À l'écran |
|---|---|---|
| `ValidationException` | Donnée incorrecte ou règle métier non respectée. La clé est le champ en cause | Livewire l'affiche seul sous le champ de même nom ; prévoir un message général pour les autres clés |
| `AuthorizationException` | Ce compte n'a pas le droit, ou pas ici | Page 403 |
| `ModelNotFoundException` | L'élément n'existe pas, ou pas dans le périmètre | Page 404 |

Clés communes à beaucoup d'opérations, non répétées plus bas :

- `annee` : l'année est clôturée, elle ne se modifie plus.
- `examen` : l'examen n'est pas ouvert, ou il est clos ou annulé.
- `epreuve` : l'épreuve est retirée ou n'a pas encore eu lieu.
- `motif` : l'opération demande un motif.
- `calcul` : des notes ou des règles ont changé, le calcul est à refaire.
- `sauvegarde` : la sauvegarde préalable a échoué, rien n'a changé.

## 3. Droits

Une permission s'écrit `module.action`. Elle vaut dans un périmètre : tout l'établissement, une année, un niveau, une série,
une classe, une matière, un examen ou un élève.

| Besoin | Appel |
|---|---|
| Ce compte peut-il ? | `Autorisation::peut($compte, 'notes.saisir', $feuille)` |
| Refuser sinon | `Autorisation::exiger($compte, 'notes.saisir', $feuille)` |
| Exiger le droit sur tout l'établissement | `Autorisation::exigerPartout($compte, 'annees.creer')` |
| Ne lire que ce qu'il peut voir | `Autorisation::limiter(Eleve::query(), $compte, 'eleves.consulter')` |

La liste des permissions est dans `app/Support/Autorisation/MatricePermissions.php`, celle des pages dans `PermissionsPages.php`.

## 4. Routes

Une page des quatre espaces passe par plusieurs contrôles : connexion, compte actif, session valable, mot de passe provisoire
déjà changé, puis droit d'ouvrir l'espace et la page. Avec plusieurs permissions, une seule suffit. « Démo » : l'écran montre encore
des données de démonstration, le backend est prêt mais pas branché.

### Connexion et accès

| Méthode | Adresse | Nom | Qui peut l’ouvrir | État |
|---|---|---|---|---|
| GET | `/` | `espaces` | Compte connecté | Réel |
| GET | `/acces-refuse` | `acces-refuse` | Tout le monde | Réel |
| GET | `/connexion` | `connexion` | Visiteur | Réel |
| POST | `/connexion` | `connexion.store` | Visiteur | Réel |
| GET | `/connexion/compte-desactive` | `connexion.compte-desactive` | Tout le monde | Réel |
| POST | `/deconnexion` | `deconnexion` | Compte connecté | Réel |
| GET | `/documentation` | `documentation.index` | Compte connecté | Réel |
| GET | `/documentation/{page}` | `documentation.page` | Selon le guide : ses espaces, ou le proviseur pour la partie technique | Réel |
| GET | `/mon-mot-de-passe` | `mot-de-passe.premier` | Compte connecté | Réel |
| POST | `/mon-mot-de-passe` | `mot-de-passe.premier.store` | Compte connecté | Réel |
| GET | `/mot-de-passe-oublie` | `mot-de-passe.oublie` | Tout le monde | Réel |
| POST | `/mot-de-passe-oublie` | `mot-de-passe.envoyer` | Tout le monde (6 essais par minute) | Réel |
| GET | `/mot-de-passe-oublie/envoye` | `mot-de-passe.envoye` | Tout le monde | Réel |
| POST | `/nouveau-mot-de-passe` | `mot-de-passe.enregistrer` | Tout le monde (6 essais par minute) | Réel |
| GET | `/nouveau-mot-de-passe/{jeton}` | `mot-de-passe.nouveau` | Tout le monde | Réel |

### Administration

| Méthode | Adresse | Nom | Qui peut l’ouvrir | État |
|---|---|---|---|---|
| GET | `/administration` | `administration.accueil` | Profil administratif | Réel |
| GET | `/administration/acces` | `administration.acces.index` | `utilisateurs.consulter`, `profils.modifier`, `permissions.deleguer` | Comptes réels ; profils et délégations en démo |
| GET | `/administration/acces/nouveau` | `administration.acces.create` | `utilisateurs.creer_administrateur`, `utilisateurs.creer_enseignant`, `utilisateurs.creer_compte_eleve`, `utilisateurs.creer_compte_parent` | Réel |
| GET | `/administration/acces/profils/{profil}/permissions` | `administration.acces.profils.permissions` | `profils.modifier` | Démo |
| GET | `/administration/acces/utilisateurs/{utilisateur}` | `administration.acces.utilisateurs.show` | `utilisateurs.consulter` | Réel |
| GET | `/administration/acces/utilisateurs/{utilisateur}/modifier` | `administration.acces.utilisateurs.edit` | `utilisateurs.modifier` | Réel |
| GET | `/administration/annees` | `administration.annees.index` | `annees.consulter` | Réel |
| GET | `/administration/annees/nouvelle` | `administration.annees.create` | `annees.creer` | Réel |
| GET | `/administration/annees/promotions` | `administration.annees.promotions` | `annees.preparer` | Réel |
| GET | `/administration/annees/{annee}/cloture` | `administration.annees.cloture` | `annees.controler_cloture` | Réel |
| GET | `/administration/archives` | `administration.archives.index` | `archives.consulter`, `audit.consulter`, `sauvegardes.consulter` | Réel |
| GET | `/administration/configuration` | `administration.configuration.index` | `configuration.consulter` | Démo |
| GET | `/administration/configuration/bulletin` | `administration.configuration.bulletin` | `configuration.configurer_bulletins` | Réel |
| GET | `/administration/configuration/notifications/historique` | `administration.configuration.notifications.historique` | `notifications.consulter_historique` | Démo |
| GET | `/administration/delegue` | `administration.delegue.accueil` | Profil administratif | Démo |
| GET | `/administration/deliberations` | `administration.deliberations.index` | `deliberations.consulter` | Réel |
| GET | `/administration/deliberations/{classe}` | `administration.deliberations.show` | `deliberations.consulter` | Réel |
| GET | `/administration/documents` | `administration.documents.index` | `documents.consulter_bulletins` | Réel |
| GET | `/administration/eleves` | `administration.eleves.index` | `eleves.consulter`, `parents.consulter`, `inscriptions.consulter` | Réel |
| GET | `/administration/eleves/nouveau` | `administration.eleves.create` | `eleves.creer` | Réel |
| GET | `/administration/eleves/parents/{parent}/enfants` | `administration.eleves.parents.enfants` | `parents.associer` | Réel |
| GET | `/administration/eleves/{eleve}` | `administration.eleves.show` | `eleves.consulter` | Démo |
| GET | `/administration/eleves/{eleve}/changement-classe` | `administration.eleves.classe` | `eleves.changer_classe` | Démo |
| GET | `/administration/enseignants` | `administration.enseignants.index` | `enseignants.consulter`, `affectations.consulter_toutes`, `affectations.remplacer` | Réel |
| GET | `/administration/examens` | `administration.examens.index` | `examens.consulter` | Réel |
| GET | `/administration/examens/nouveau` | `administration.examens.create` | `examens.creer` | Réel |
| GET | `/administration/examens/{examen}` | `administration.examens.show` | `examens.consulter` | Réel |
| GET | `/administration/notes` | `administration.notes.index` | `notes.consulter` | Démo |
| GET | `/administration/notes/correction` | `administration.notes.correction` | `notes.corriger` | Démo |
| GET | `/administration/notes/rattrapages` | `administration.notes.rattrapages` | `examens.consulter` | Démo |
| GET | `/administration/notes/{classe}` | `administration.notes.show` | `notes.consulter` | Démo |
| POST | `/administration/notes/{classe}/valider` | `administration.notes.valider` | `notes.valider` | Démo |
| GET | `/administration/organisation` | `administration.organisation.index` | `configuration.consulter` | Réel |
| GET | `/administration/publication` | `administration.publication.index` | `publications.preparer` | Réel |
| GET | `/administration/publication/correction` | `administration.publication.correction` | `archives.corriger` | Démo |
| GET | `/administration/publication/historique` | `administration.publication.historique` | `publications.consulter` | Réel |
| GET | `/administration/statistiques` | `administration.statistiques` | `statistiques.consulter_etablissement` | Réel |

### Enseignant

| Méthode | Adresse | Nom | Qui peut l’ouvrir | État |
|---|---|---|---|---|
| GET | `/enseignant` | `enseignant.classes.index` | `affectations.consulter_les_siennes` | Réel |
| GET | `/enseignant/appreciations` | `enseignant.appreciations.index` | `notes.saisir` | Démo |
| GET | `/enseignant/saisie` | `enseignant.saisie.index` | `notes.saisir` | Réel |
| GET | `/enseignant/saisie/{classe}` | `enseignant.saisie.show` | `notes.saisir` | Réel |

### Élève

| Méthode | Adresse | Nom | Qui peut l’ouvrir | État |
|---|---|---|---|---|
| GET | `/eleve` | `eleve.accueil` | `notes.consulter_les_siennes` | Réel |
| GET | `/eleve/documents/{type}/{resultat}` | `eleve.documents.telecharger` | `documents.consulter_les_siens` | Réel |
| GET | `/eleve/historique` | `eleve.historique` | `archives.consulter_son_historique` | Réel |
| GET | `/eleve/notifications` | `eleve.notifications.index` | `notifications.consulter` | Réel |
| GET | `/eleve/resultats` | `eleve.resultats.index` | `notes.consulter_les_siennes` | Réel |
| GET | `/eleve/resultats/bulletin` | `eleve.resultats.bulletin` | `documents.consulter_les_siens` | Réel |

### Parent

| Méthode | Adresse | Nom | Qui peut l’ouvrir | État |
|---|---|---|---|---|
| GET | `/parent` | `parent.enfants` | `parents.consulter_enfants` | Réel |
| GET | `/parent/documents/{type}/{resultat}` | `parent.documents.telecharger` | `documents.consulter_enfants` | Réel |
| GET | `/parent/documents/{enfant?}` | `parent.documents` | `documents.consulter_enfants` | Réel |
| GET | `/parent/notifications` | `parent.notifications` | `notifications.consulter` | Réel |
| GET | `/parent/resultats/{enfant?}` | `parent.resultats` | `parents.consulter_resultats_enfants` | Réel |

## 5. Lire des données

Ces classes de `app/Support` contrôlent le droit et limitent au périmètre du lecteur (`$lecteur`).

| Pour afficher | Appel | Droit |
|---|---|---|
| Tableau de bord | `TableauDeBord::lire($lecteur)` ; `null` sans année courante | `statistiques.consulter_tableau_bord` |
| Statistiques de l'école ou d'une classe | `StatistiquesResultats::lire($lecteur, $source, $classe)` | `statistiques.consulter_etablissement` ou `consulter_classe` |
| Statistiques d'une matière | `StatistiquesResultats::matiere($lecteur, $source, $matiere)` | `statistiques.consulter_matiere` |
| Suivi des saisies d'un examen | `ControleNotes::suivi($lecteur, $examen)` | `notes.consulter` |
| Dossier d'une délibération | `DossierDeliberation::lire($lecteur, $deliberation)` | `deliberations.consulter` |
| Inscriptions d'un élève | `ParcoursEleve::pour($lecteur, $eleve)` | `eleves.consulter_historique` |
| Années archivées, parcours complet | `Archives::annees($lecteur)`, `Archives::parcours($lecteur, $eleve)` | `archives.consulter` ou `archives.consulter_pedagogiques` |
| Parcours vu par la famille | `Archives::parcoursPublie($lecteur, $eleve)` | `archives.consulter_son_historique` ou `archives.consulter_historique_enfant` |
| Résultats publiés d'un élève | `ResultatsPublies::lister($lecteur, $eleve)`, `lire($lecteur, $id)` | `publications.consulter` |
| Historique des publications | `ResultatsPublies::historique($lecteur)` | `publications.consulter` |
| Notifications | `MesNotifications::pour($lecteur)`, `nonLues()`, `marquerLues()` | `notifications.consulter`, les siennes seulement |
| Journaux | `ConsultationJournal::operations($lecteur, $filtres)`, `connexions()` | permissions `audit.…` |
| Sauvegardes et restaurations | `Registre::sauvegardes($lecteur)`, `restaurations()` | `sauvegardes.consulter`, `sauvegardes.consulter_restaurations` |

`$source` est un `Examen`, une `Periode` ou une `AnneeScolaire`. Une méthode qui rend un `Builder` laisse l'écran paginer.

Sans contrôle de droit, à appeler après l'avoir fait : `ProgrammeClasse::matieres()` et `coefficient()`,
`RechercheDoublons::pour()`, `ControleNotes::anomalies()`, `ControleExamen::manques()` et `blocages()`.

## 6. Du calcul à la famille

1. `Examens\ChangerStatutExamen` ouvre l'examen ; `Examens\EnregistrerPresences` et `Notes\SaisirNotes` le remplissent.
2. `Notes\ChangerEtatFeuille` : soumise, validée, verrouillée. Puis l'examen se clôt.
3. `Resultats\CalculerResultats`, puis `Resultats\ValiderResultats` ; `Resultats\GenererClassement` si le rang est utile.
4. `Publication\PreparerPublication` montre ce qui bloque, `Publication\PublierResultats` publie.
5. Une note publiée est fausse : `Publication\DemanderCorrection`, `Publication\TraiterCorrection`, puis de nouveau 3 et 4. L'année
   est à recalculer après ses périodes.

## 7. Opérations

Les statuts, natures et autres listes de valeurs sont dans `app/Enums` : le code attend la valeur écrite (`'classe'`,
`'composition'`) ou l'énumération, selon le type indiqué. « Refus propres » cite les clés écrites dans l'opération ; une donnée
mal remplie est aussi refusée sous le nom de son champ.

### Connexion

#### `Administration\SeConnecter`

Vérifie un identifiant et un mot de passe, puis ouvre la session si le compte est actif. Le message d'échec ne dit jamais si l'identifiant existe.

- Données :
  - `identifiant` : `string`
  - `motDePasse` : `string`
  - `ip` : `string`
- Droit : aucun : personne n’est encore connecté.
- Refus propres à l’opération : `connexion`.
- Rend : `User` (le compte reconnu ; la session n'est ouverte que s'il est actif).

### Comptes

#### `Administration\Comptes\ChangerStatutCompte`

Active, désactive ou suspend un compte ; son historique reste.

- Données :
  - `compte` : `User`
  - `statut` : `StatutCompte`
  - `motif` : `?string` (facultatif)
- Droit : **à vérifier par l’appelant** : `authorize('changerStatut', $compte)`.
- Refus propres à l’opération : `statut`.

#### `Administration\Comptes\ChoisirMotDePasse`

Le titulaire du compte choisit son mot de passe : première connexion ou lien reçu par courriel.

- Données :
  - `compte` : `User`
  - `motDePasse` : `string`
  - `parLien` : `bool` (facultatif) — mot de passe oublié : l'événement va aussi au journal des connexions (F-AUD-001)
- Droit : aucun : le titulaire du compte, pour lui-même.

#### `Administration\Comptes\CreerCompte`

Crée un compte individuel avec un mot de passe provisoire.

- Données :
  - `donnees` : `array{name: string, identifiant: string, email: ?string, telephone: ?string}`
  - `role` : `string`
  - `operation` : `string` — permission exercée, reprise au journal
- Droit : **à vérifier par l’appelant** : `utilisateurs.creer_administrateur`, `creer_enseignant`, `creer_compte_eleve` ou `creer_compte_parent` selon le rôle.
- Rend : `array` (array{0: User, 1: string} le compte et son mot de passe provisoire, montré une seule fois).

#### `Administration\Comptes\ModifierCompte`

Modifie les informations d'un compte et garde l'ancienne valeur au journal.

- Données :
  - `compte` : `User`
  - `donnees` : `array{name: string, identifiant: string, email: ?string, telephone: ?string}`
- Droit : **à vérifier par l’appelant** : `authorize('modifier', $compte)`.

#### `Administration\Comptes\OuvrirCompte`

Ouvre le compte de connexion d'un élève, d'un parent ou d'un enseignant depuis son dossier. L'élève se connecte avec son matricule, le parent avec son téléphone.

- Données :
  - `personne` : `Eleve|ParentEleve|Enseignant`
  - `identifiant` : `?string` (facultatif) — pour un enseignant seulement
- Droit : `utilisateurs.creer_compte_eleve`, `utilisateurs.creer_compte_parent` ou `utilisateurs.creer_enseignant`, selon la personne.
- Refus propres à l’opération : `compte`, `identifiant`, `telephone`.
- Rend : `array` (array{0: User, 1: string} le compte et son mot de passe provisoire, montré une seule fois).

#### `Administration\Comptes\ReinitialiserAcces`

Remplace le mot de passe par un provisoire. Les sessions ouvertes tombent à leur requête suivante : le mot de passe enregistré en session ne correspond plus (middleware auth.session).

- Données :
  - `compte` : `User`
- Droit : **à vérifier par l’appelant** : `authorize('reinitialiser', $compte)`.
- Rend : `string` (mot de passe provisoire, montré une seule fois et jamais journalisé).

### Permissions et délégations

#### `Administration\Droits\AttribuerPermission`

Accorde une permission complémentaire, explicite et limitée à un périmètre.

- Données :
  - `compte` : `User`
  - `permission` : `string`
  - `cibles` : `list<Cible>`
  - `fin` : `?CarbonInterface` (facultatif)
  - `motif` : `?string` (facultatif)
- Droit : `permissions.attribuer`, et posséder soi-même la permission donnée.

#### `Administration\Droits\DeleguerPermissions`

Prête des permissions à un autre compte, avec une date de fin si c'est temporaire.

- Données :
  - `delegataire` : `User`
  - `permissions` : `list<string>`
  - `cibles` : `list<Cible>`
  - `motif` : `string`
  - `debut` : `?CarbonInterface` (facultatif)
  - `fin` : `?CarbonInterface` (facultatif)
- Droit : `permissions.deleguer`, et posséder soi-même les permissions prêtées.
- Refus propres à l’opération : `motif`.
- Rend : `Delegation`.

#### `Administration\Droits\RetirerPermission`

Retire une permission complémentaire et ferme ses périmètres.

- Données :
  - `compte` : `User`
  - `permission` : `string`
  - `motif` : `?string` (facultatif)
- Droit : `permissions.attribuer`.
- Refus propres à l’opération : `permissions`.

#### `Administration\Droits\RevoquerDelegation`

Met fin tout de suite à une délégation : par son auteur ou par le proviseur.

- Données :
  - `delegation` : `Delegation`
  - `motif` : `string`
- Droit : l’auteur de la délégation, ou le proviseur.
- Refus propres à l’opération : `delegation`, `motif`.

### Profils administratifs

#### `Administration\Profils\AppliquerDroitsProfil`

Met en vigueur un brouillon pour tous les comptes du profil : l'action explicite demandée par RB-ADM-005.

- Données :
  - `version` : `VersionProfil`
- Droit : `profils.modifier`.
- Refus propres à l’opération : `version`.

#### `Administration\Profils\AttribuerProfil`

Donne un profil administratif à un membre du personnel, dans un périmètre.

- Données :
  - `compte` : `User`
  - `profil` : `ProfilAdministratif`
  - `cibles` : `list<Cible>`
  - `fin` : `?CarbonInterface` (facultatif)
  - `motif` : `?string` (facultatif)
- Droit : `permissions.attribuer`, et posséder soi-même les droits du profil ; en plus `utilisateurs.creer_administrateur` si le compte n’est pas encore administratif.
- Refus propres à l’opération : `profil`.

#### `Administration\Profils\ChangerEtatProfil`

Active ou désactive un profil. Désactivé, il ne donne plus aucun droit mais garde son historique.

- Données :
  - `profil` : `ProfilAdministratif`
  - `actif` : `bool`
  - `motif` : `?string` (facultatif)
- Droit : `profils.modifier`.

#### `Administration\Profils\CreerProfil`

Crée un profil administratif ; ses droits restent un brouillon jusqu’à AppliquerDroitsProfil.

- Données :
  - `nom` : `string`
  - `description` : `?string`
  - `permissions` : `list<string>`
- Droit : `profils.creer`.
- Rend : `ProfilAdministratif`.

#### `Administration\Profils\DupliquerProfil`

Copie un profil sous un autre nom, avec ses droits en vigueur ou, à défaut, son brouillon.

- Données :
  - `modele` : `ProfilAdministratif`
  - `nom` : `string`
- Droit : `profils.creer`.
- Rend : `ProfilAdministratif`.

#### `Administration\Profils\ModifierProfil`

Change le nom et la description d'un profil, jamais ses droits.

- Données :
  - `profil` : `ProfilAdministratif`
  - `nom` : `string`
  - `description` : `?string`
- Droit : `profils.modifier`.
- Refus propres à l’opération : `nom`.

#### `Administration\Profils\PreparerDroitsProfil`

Prépare de nouveaux droits en brouillon : les comptes qui portent le profil ne changent pas.

- Données :
  - `profil` : `ProfilAdministratif`
  - `permissions` : `list<string>`
  - `motif` : `?string` (facultatif)
- Droit : `profils.modifier`.
- Rend : `VersionProfil`.

#### `Administration\Profils\RetirerProfil`

Retire un profil administratif et ferme ses périmètres, qui restent dans l'historique.

- Données :
  - `compte` : `User`
  - `profil` : `ProfilAdministratif`
  - `motif` : `?string` (facultatif)
- Droit : `permissions.attribuer`.
- Refus propres à l’opération : `profil`.

### Configuration de l’établissement

#### `Configuration\ChangerEtatElement`

Active ou désactive un élément du catalogue : rien n'est supprimé.

- Données :
  - `element` : `Niveau|Serie|Classe|Matiere|Bareme`
  - `actif` : `bool`
- Droit : `configuration.configurer_niveaux`, `_series`, `_classes`, `_matieres` ou `_baremes`, selon l’élément.
- Refus propres à l’opération : `actif`.

#### `Configuration\ChangerLogo`

Remplace le logo. L'ancien fichier reste : des documents déjà produits peuvent l'utiliser.

- Données :
  - `logo` : `UploadedFile`
- Droit : `configuration.modifier_identite`, sur tout l’établissement.
- Rend : `Etablissement`.

#### `Configuration\EnregistrerBareme`

Crée ou modifie une échelle de notation. Un barème déjà utilisé garde ses valeurs : les changer fausserait les notes saisies. On en crée un autre et on désactive l'ancien.

- Données :
  - `donnees` : `array{libelle: string, note_minimale: string, note_maximale: string, pas?: ?string}` — notes en texte, virgule ou point
  - `bareme` : `?Bareme` (facultatif)
- Droit : `configuration.configurer_baremes`, sur tout l’établissement.
- Refus propres à l’opération : `libelle`, `note_maximale`, `note_minimale`, `pas`.
- Rend : `Bareme`.

#### `Configuration\ModifierIdentite`

Nom, coordonnées et couleurs de l'établissement ; crée la fiche la première fois.

- Données :
  - `donnees` : `array<string, ?string>` — colonnes de etablissements, sans le logo (ChangerLogo)
- Droit : `configuration.modifier_identite`, sur tout l’établissement.
- Refus propres à l’opération : `adresse`, `chef_etablissement`, `couleur_principale`, `couleur_secondaire`, `courriel`, `nom`, `sigle`, `telephone`.
- Rend : `Etablissement`.

#### `Configuration\PreparerParametresCalcul`

Prépare une nouvelle version des règles de calcul : moyennes, arrondi ou troncature, départage, ex æquo. Elle ne sert qu'après ValiderParametres.

- Données :
  - `donnees` : `array<string, mixed>` — colonnes de parametres_calcul, « poids_periodes » par numéro de période, et « criteres » : liste ordonnée de {critere, sens}
- Droit : `configuration.configurer_calcul`, sur tout l’établissement.
- Refus propres à l’opération : `criteres`, `methode_moyenne_generale`, `methode_moyenne_matiere`, `mode_presentation`, `nombre_decimales`, `numerotation_ex_aequo`, `poids_classe`, `poids_composition`, `poids_periodes`.
- Rend : `ParametresCalcul`.

#### `Configuration\PreparerParametresNotation`

Prépare une nouvelle version des règles de notation : base commune, absences, dispenses, non évalué, hors barème. Elle ne sert qu'après ValiderParametres.

- Données :
  - `donnees` : `array<string, mixed>`
- Droit : `configuration.configurer_calcul`, sur tout l’établissement.
- Refus propres à l’opération : `base_commune`, `note_hors_bareme`.
- Rend : `ParametresNotation`.

#### `Configuration\ValiderParametres`

Met une version en vigueur et la fige. L'ancienne reste consultable, et rien de déjà calculé ne change.

- Données :
  - `parametres` : `ParametresNotation|ParametresCalcul|VersionProgression|ReglageStatistiques`
- Droit : `configuration.configurer_calcul` (notation, calcul) ou `configuration.modifier_parametres` (progression, statistiques).
- Refus propres à l’opération : `regles`, `version`.

### Organisation pédagogique

#### `Pedagogie\AssocierSeries`

Choisit les séries et filières proposées dans un niveau.

- Données :
  - `niveau` : `Niveau`
  - `series` : `list<int>` — identifiants ; remplace la liste actuelle
- Droit : `configuration.configurer_series`, sur tout l’établissement.
- Refus propres à l’opération : `series`.

#### `Pedagogie\ChangerStatutClasse`

Ferme ou rouvre une classe pour une année. Une classe qui a des élèves ne se ferme pas.

- Données :
  - `classe` : `ClasseAnnuelle`
  - `statut` : `StatutClasse`
- Droit : `configuration.configurer_classes`, sur tout l’établissement.
- Refus propres à l’opération : `statut`.

#### `Pedagogie\DefinirCoefficient`

Fixe ou change un coefficient. Le premier vaut dès le début de l'année. Ensuite, un changement ferme l'ancien la veille et ne vaut jamais pour des jours déjà passés. Zéro : la matière s'affiche au bulletin sans compter dans la moyenne générale.

- Données :
  - `matiere` : `MatiereEnseignee`
  - `donnees` : `array{valeur: string, applicable_du?: ?string, motif?: ?string}` — valeur en texte, virgule ou point ; date en AAAA-MM-JJ
- Droit : `configuration.configurer_coefficients`, sur tout l’établissement.
- Refus propres à l’opération : `applicable_du`, `motif`, `valeur`.
- Rend : `Coefficient`.

#### `Pedagogie\EnregistrerClasse`

Crée ou modifie une classe permanente. Les années déjà ouvertes gardent leur niveau et leur série, copiés dans la classe annuelle.

- Données :
  - `donnees` : `array{niveau_id: int, serie_id?: ?int, code: string, nom: string}`
  - `classe` : `?Classe` (facultatif)
- Droit : `configuration.configurer_classes`, sur tout l’établissement.
- Refus propres à l’opération : `code`, `niveau_id`, `nom`, `serie_id`.
- Rend : `Classe`.

#### `Pedagogie\EnregistrerCycle`

Crée ou modifie un cycle, qui regroupe des niveaux.

- Données :
  - `donnees` : `array{libelle: string, ordre: int}`
  - `cycle` : `?Cycle` (facultatif)
- Droit : `configuration.configurer_niveaux`, sur tout l’établissement.
- Refus propres à l’opération : `libelle`, `ordre`.
- Rend : `Cycle`.

#### `Pedagogie\EnregistrerMatiere`

Crée ou modifie une matière du catalogue. Son enseignement dans une classe se règle par année.

- Données :
  - `donnees` : `array{code: string, libelle: string, libelle_court?: ?string}`
  - `matiere` : `?Matiere` (facultatif)
- Droit : `configuration.configurer_matieres`, sur tout l’établissement.
- Refus propres à l’opération : `code`, `libelle`, `libelle_court`.
- Rend : `Matiere`.

#### `Pedagogie\EnregistrerNiveau`

Crée ou modifie un niveau. L'ordre est unique : il désigne le niveau suivant à la promotion.

- Données :
  - `donnees` : `array{cycle_id: int, code: string, libelle: string, ordre: int}`
  - `niveau` : `?Niveau` (facultatif)
- Droit : `configuration.configurer_niveaux`, sur tout l’établissement.
- Refus propres à l’opération : `code`, `cycle_id`, `libelle`, `ordre`.
- Rend : `Niveau`.

#### `Pedagogie\EnregistrerSerie`

Crée ou modifie une série ou une filière.

- Données :
  - `donnees` : `array{code: string, libelle: string, nature: string|NatureSerie}`
  - `serie` : `?Serie` (facultatif)
- Droit : `configuration.configurer_series`, sur tout l’établissement.
- Refus propres à l’opération : `code`, `libelle`, `nature`.
- Rend : `Serie`.

#### `Pedagogie\EnseignerMatiere`

Associe une matière, pour une année, à une classe, une série ou un niveau. Niveau et série ensemble : la série dans ce niveau seulement.

- Données :
  - `annee` : `AnneeScolaire`
  - `matiere` : `Matiere`
  - `donnees` : `array{classe_annuelle_id?: ?int, niveau_id?: ?int, serie_id?: ?int, bareme_id?: ?int, obligatoire?: bool, ordre_affichage?: ?int}`
- Droit : `configuration.configurer_matieres`, sur tout l’établissement.
- Refus propres à l’opération : `bareme_id`, `classe_annuelle_id`, `matiere`, `niveau_id`, `obligatoire`, `ordre_affichage`, `serie_id`.
- Rend : `MatiereEnseignee`.

#### `Pedagogie\ModifierClasseAnnuelle`

Change le libellé ou l'effectif maximum d'une classe pour une seule année.

- Données :
  - `classe` : `ClasseAnnuelle`
  - `donnees` : `array{libelle: string, effectif_maximum?: ?int}`
- Droit : `configuration.configurer_classes`, sur tout l’établissement.
- Refus propres à l’opération : `effectif_maximum`.
- Rend : `ClasseAnnuelle`.

#### `Pedagogie\ModifierMatiereEnseignee`

Change le barème par défaut, le caractère obligatoire ou l'ordre d'une matière, pour une seule année.

- Données :
  - `matiere` : `MatiereEnseignee`
  - `donnees` : `array{bareme_id?: ?int, obligatoire?: bool, ordre_affichage?: ?int}` — seuls les champs donnés changent
- Droit : `configuration.configurer_matieres`, sur tout l’établissement.
- Rend : `MatiereEnseignee`.

#### `Pedagogie\OuvrirClasse`

Ouvre une classe du catalogue pour une année, avec son niveau et sa série du moment.

- Données :
  - `annee` : `AnneeScolaire`
  - `classe` : `Classe`
  - `donnees` : `array{libelle?: ?string, effectif_maximum?: ?int}` (facultatif) — libellé : le nom de la classe par défaut
- Droit : `configuration.configurer_classes`, sur tout l’établissement.
- Refus propres à l’opération : `classe`.
- Rend : `ClasseAnnuelle`.

### Années scolaires

#### `AnneesScolaires\ActiverAnnee`

Fait d'une année l'année courante. L'ancienne n'est plus courante, mais reste active jusqu'à sa clôture. Aucun élève n'est inscrit ni promu.

- Données :
  - `annee` : `AnneeScolaire`
- Droit : `annees.activer`, sur tout l’établissement.
- Refus propres à l’opération : `annee`, `periodes`, `reprise`.
- Rend : `AnneeScolaire`.

#### `AnneesScolaires\AnnulerReprise`

Abandonne une reprise préparée ; sa trace reste.

- Données :
  - `reprise` : `RepriseConfiguration`
- Droit : `annees.reprendre`, sur tout l’établissement.
- Refus propres à l’opération : `reprise`.

#### `AnneesScolaires\CloturerAnnee`

Clôture une année : elle ne se modifie plus, elle se consulte. Elle reste l'année affichée jusqu'à l'activation de la suivante.

- Données :
  - `annee` : `AnneeScolaire`
  - `motif` : `?string` (facultatif)
  - `malgreBlocages` : `bool` (facultatif) — procédure exceptionnelle : le proviseur passe outre, avec un motif (V1)
- Droit : `annees.cloturer`, sur tout l’établissement.
- Refus propres à l’opération : `annee`, `motif`.
- Rend : `AnneeScolaire`.

#### `AnneesScolaires\ControlerCloture`

Montre où en est une année avant sa clôture, sans rien changer.

- Données :
  - `annee` : `AnneeScolaire`
- Droit : `annees.controler_cloture`, sur tout l’établissement.
- Rend : `ControleCloture`.

#### `AnneesScolaires\CreerAnnee`

Crée une année scolaire, en préparation.

- Données :
  - `donnees` : `array{intitule: string, date_debut: string, date_fin: string}` — dates en AAAA-MM-JJ
- Droit : `annees.creer`, sur tout l’établissement.
- Refus propres à l’opération : `date_debut`, `date_fin`, `intitule`.
- Rend : `AnneeScolaire`.

#### `AnneesScolaires\DefinirPeriodes`

Fixe les dates des trois trimestres ou des deux semestres, les mêmes pour tous les niveaux.

- Données :
  - `annee` : `AnneeScolaire`
  - `periodes` : `list<array{date_debut: string, date_fin: string}>` — toutes, dans l'ordre
  - `type` : `TypePeriode` (facultatif)
- Droit : `annees.preparer`, sur tout l’établissement.
- Refus propres à l’opération : `periodes`, `type`.

#### `AnneesScolaires\ModifierAnnee`

Corrige l'intitulé et les dates d'une année. Le début ne bouge plus une fois l'année active.

- Données :
  - `annee` : `AnneeScolaire`
  - `donnees` : `array{intitule: string, date_debut: string, date_fin: string}` — dates en AAAA-MM-JJ
- Droit : `annees.preparer`, sur tout l’établissement.
- Refus propres à l’opération : `date_debut`, `date_fin`, `intitule`.
- Rend : `AnneeScolaire`.

#### `AnneesScolaires\PreparerReprise`

Choisit ce qu'on reprend d'une année vers une année en préparation. Rien n'est copié avant ValiderReprise. Niveaux et séries sont permanents : ils n'ont pas à être repris. Un examen se reprend à part, avec DupliquerExamen.

- Données :
  - `source` : `AnneeScolaire`
  - `cible` : `AnneeScolaire`
  - `elements` : `array{classes?: list<int>, matieres?: list<int>, coefficients?: bool}` — identifiants des classes et matières de l'année source
- Droit : `annees.reprendre`, sur tout l’établissement.
- Refus propres à l’opération : `cible`, `classes`, `coefficients`, `matieres`, `source`.
- Rend : `RepriseConfiguration`.

#### `AnneesScolaires\ValiderReprise`

Copie les éléments choisis dans la nouvelle année. Ce sont de nouvelles lignes : les changer ne touche pas l'année d'origine. Ce qui existe déjà dans la nouvelle année est gardé tel quel. Aucun élève n'est repris.

- Données :
  - `reprise` : `RepriseConfiguration`
- Droit : `annees.reprendre`, sur tout l’établissement.
- Refus propres à l’opération : `reprise`.
- Rend : `RepriseConfiguration`.

### Élèves et inscriptions

#### `Eleves\AjouterResultatAnterieur`

Ajoute un résultat d'un autre établissement, avec sa provenance et sa période.

- Données :
  - `inscription` : `Inscription`
  - `donnees` : `array<string, mixed>` — colonnes de resultats_anterieurs ; notes en texte, jamais converties
- Droit : `eleves.modifier`.
- Refus propres à l’opération : `etablissement_origine`, `inscription`, `matiere_id`, `matiere_origine`, `nature`, `note_maximale`, `periode_origine`, `valeur`.
- Rend : `ResultatAnterieur`.

#### `Eleves\ChangerClasse`

Change un élève de classe directement ; l'ancienne classe reste dans l'historique.

- Données :
  - `inscription` : `Inscription`
  - `nouvelle` : `ClasseAnnuelle`
  - `donnees` : `array{date_effet: string, motif: string}` — date en AAAA-MM-JJ, aujourd'hui au plus tard
- Droit : `eleves.changer_classe`.
- Refus propres à l’opération : `date_effet`, `motif`.
- Rend : `ChangementClasse`.

#### `Eleves\ChangerStatutInscription`

Soumet, valide, annule, suspend ou reprend une inscription, selon les passages prévus par le MCD (page 8). Elle se termine par un départ (EnregistrerDepart) ou à la clôture de l'année.

- Données :
  - `inscription` : `Inscription`
  - `statut` : `StatutInscription`
  - `motif` : `?string` (facultatif)
- Droit : `eleves.creer` pour soumettre, `inscriptions.valider` pour le reste.
- Refus propres à l’opération : `classe`, `motif`, `statut`.
- Rend : `Inscription`.

#### `Eleves\DemanderChangement`

Enregistre une demande motivée de changement de classe ; rien ne bouge avant TraiterDemande.

- Données :
  - `inscription` : `Inscription`
  - `nouvelle` : `ClasseAnnuelle`
  - `donnees` : `array{date_effet: string, motif: string}` — date souhaitée, en AAAA-MM-JJ
- Droit : `eleves.modifier`.
- Refus propres à l’opération : `date_effet`, `motif`.
- Rend : `ChangementClasse`.

#### `Eleves\EnregistrerDepart`

Enregistre le départ d'un élève et termine son inscription. Le dossier, les notes et le compte restent ; le compte se désactive à part, avec ChangerStatutCompte.

- Données :
  - `inscription` : `Inscription`
  - `donnees` : `array{date: string, motif: string, situation_administrative?: ?string}` — date en AAAA-MM-JJ, aujourd'hui au plus tard
- Droit : `eleves.enregistrer_depart`.
- Refus propres à l’opération : `date`, `inscription`, `motif`, `situation_administrative`.
- Rend : `Depart`.

#### `Eleves\EnregistrerEleve`

Crée ou modifie le dossier permanent d'un élève.

- Données :
  - `donnees` : `array<string, mixed>` — colonnes de eleves, sans le matricule : il est attribué ici et ne change plus
  - `eleve` : `?Eleve` (facultatif)
  - `doublonsVerifies` : `list<int>` (facultatif) — dossiers ressemblants que l'auteur a vus et déclare différents
- Droit : `eleves.creer` ou `eleves.modifier`.
- Refus propres à l’opération : `ancien_identifiant`, `date_naissance`, `doublons`, `identifiant_administratif`, `lieu_naissance`, `sexe`.
- Rend : `Eleve`.

#### `Eleves\ModifierInscription`

Corrige une inscription avant sa validation. Après, on passe par un changement de classe.

- Données :
  - `inscription` : `Inscription`
  - `classe` : `ClasseAnnuelle`
  - `donnees` : `array{date_effet: string, decision_administrative?: ?string}` — date en AAAA-MM-JJ
- Droit : `eleves.creer`.
- Refus propres à l’opération : `classe`, `date_effet`, `decision_administrative`, `inscription`.
- Rend : `Inscription`.

#### `Eleves\PreparerInscription`

Prépare l'inscription d'un élève dans une classe, pour une année. Elle n'est définitive qu'une fois validée. Le passage et le redoublement demandent une décision validée : lot 7. La réinscription d'un ancien élève : version 1.1.

- Données :
  - `eleve` : `Eleve`
  - `classe` : `ClasseAnnuelle`
  - `donnees` : `array{type?: string, date_effet?: ?string, decision_administrative?: ?string}` (facultatif) — date en AAAA-MM-JJ
- Droit : `eleves.creer`.
- Refus propres à l’opération : `classe`, `date_effet`, `decision_administrative`, `eleve`, `type`.
- Rend : `Inscription`.

#### `Eleves\TraiterDemande`

Valide, refuse ou annule une demande de changement de classe.

- Données :
  - `demande` : `ChangementClasse`
  - `decision` : `StatutChangement`
  - `motif` : `?string` (facultatif) — obligatoire pour un refus
- Droit : `eleves.traiter_transfert` ; `eleves.modifier` pour annuler.
- Refus propres à l’opération : `date_effet`, `demande`, `motif`.
- Rend : `ChangementClasse`.

### Parents

#### `Parents\AssocierParent`

Associe un parent à un élève, ou corrige cette association. Elle donne accès au dossier de l'élève : personne ne peut se l'accorder à lui-même.

- Données :
  - `parent` : `ParentEleve`
  - `eleve` : `Eleve`
  - `donnees` : `array{lien: string, contact_principal?: bool}`
- Droit : `parents.associer`.
- Refus propres à l’opération : `contact_principal`, `eleve`, `lien`, `parent`.
- Rend : `AssociationParentale`.

#### `Parents\DissocierParent`

Retire une association : le parent ne voit plus l'élève, la ligne reste dans l'historique.

- Données :
  - `association` : `AssociationParentale`
  - `motif` : `string`
- Droit : `parents.dissocier`.
- Refus propres à l’opération : `association`, `motif`.
- Rend : `AssociationParentale`.

#### `Parents\EnregistrerParent`

Crée ou modifie le dossier d'un parent ou tuteur. Un parent peut modifier le sien.

- Données :
  - `donnees` : `array<string, ?string>` — colonnes de parents
  - `parent` : `?ParentEleve` (facultatif)
- Droit : `parents.creer` ou `parents.modifier`.
- Refus propres à l’opération : `telephone_secondaire`.
- Rend : `ParentEleve`.

### Enseignants et affectations

#### `Enseignants\AffecterEnseignant`

Donne à un enseignant une matière dans une classe, pour une année.

- Données :
  - `enseignant` : `Enseignant`
  - `classe` : `ClasseAnnuelle`
  - `matiere` : `Matiere`
  - `donnees` : `array{debut?: ?string, fin?: ?string}` (facultatif) — dates en AAAA-MM-JJ ; sans début : celui de l'année
- Droit : `affectations.creer`.
- Refus propres à l’opération : `classe`, `fin`, `matiere`.
- Rend : `Affectation`.

#### `Enseignants\EnregistrerEnseignant`

Crée ou modifie le dossier d'un enseignant. Le désactiver demande de finir d'abord ses affectations.

- Données :
  - `donnees` : `array<string, mixed>` — colonnes de enseignants
  - `enseignant` : `?Enseignant` (facultatif)
- Droit : `enseignants.creer` ou `enseignants.modifier`.
- Refus propres à l’opération : `matricule`, `situation_administrative`, `statut`.
- Rend : `Enseignant`.

#### `Enseignants\RattacherCompte`

Relie un dossier d'enseignant à un compte enseignant déjà créé.

- Données :
  - `enseignant` : `Enseignant`
  - `compte` : `User`
- Droit : `utilisateurs.creer_enseignant`, sur tout l’établissement.
- Refus propres à l’opération : `compte`.
- Rend : `Enseignant`.

#### `Enseignants\RemplacerEnseignant`

Remplace un enseignant dans une classe et une matière. L'ancienne affectation reste. Définitif : elle s'arrête la veille. Temporaire : elle continue, et celle du remplaçant a une fin.

- Données :
  - `affectation` : `Affectation`
  - `remplacant` : `Enseignant`
  - `donnees` : `array{nature: string, debut: string, fin?: ?string, motif?: ?string, responsabilites_transferees?: ?string}` — dates en AAAA-MM-JJ
- Droit : `affectations.remplacer`.
- Refus propres à l’opération : `affectation`, `debut`, `enseignant`, `motif`, `nature`, `responsabilites_transferees`.
- Rend : `Remplacement`.

#### `Enseignants\TerminerAffectation`

Fixe le dernier jour d'une affectation. L'accès s'arrête seul après ce jour ; ce que l'enseignant a déjà saisi reste à son nom.

- Données :
  - `affectation` : `Affectation`
  - `fin` : `string` — dernier jour inclus, en AAAA-MM-JJ
  - `motif` : `?string` (facultatif)
- Droit : `affectations.modifier`.
- Refus propres à l’opération : `affectation`.
- Rend : `Affectation`.

### Examens

#### `Examens\AjouterParticipant`

Ajoute un élève à l’examen sur autorisation, même sans inscription validée, avec un motif.

- Données :
  - `examen` : `Examen`
  - `inscription` : `Inscription`
  - `motif` : `string`
- Droit : `examens.definir_participants`.
- Refus propres à l’opération : `eleve`, `motif`.
- Rend : `Participation`.

#### `Examens\ChangerStatutExamen`

Ouvre, clôture ou annule un examen. Clos ou annulé, il ne se rouvre pas.

- Données :
  - `examen` : `Examen`
  - `statut` : `StatutExamen`
  - `motif` : `?string` (facultatif)
- Droit : `examens.cloturer` pour clore, `examens.modifier` pour ouvrir ou annuler ; sur toutes les classes de l’examen.
- Refus propres à l’opération : `configuration`, `motif`, `participants`, `statut`.
- Rend : `Examen`.

#### `Examens\ConfigurerClasses`

Choisit les classes d’un examen. Une classe retirée garde ses lignes ; ses élèves sont retirés de l’examen.

- Données :
  - `examen` : `Examen`
  - `classes` : `list<int>` — toutes les classes voulues
  - `motif` : `?string` (facultatif)
- Droit : `examens.modifier`, sur toutes les classes de l’examen.
- Refus propres à l’opération : `classes`.
- Rend : `Examen`.

#### `Examens\ConfigurerMatiere`

Règle une matière d’une classe pour cet examen seulement : coefficient, obligatoire, retenue ou non.

- Données :
  - `examen` : `Examen`
  - `classe` : `ClasseAnnuelle`
  - `matiere` : `Matiere`
  - `donnees` : `array{coefficient?: string, obligatoire?: bool, active?: bool}`
  - `motif` : `?string` (facultatif)
- Droit : `examens.modifier`, sur toutes les classes de l’examen.
- Refus propres à l’opération : `active`, `classe`, `coefficient`, `matiere`, `obligatoire`.
- Rend : `ExamenMatiere`.

#### `Examens\CreerExamen`

Crée un examen en brouillon et y copie matières, coefficients et règles en vigueur.

- Données :
  - `periode` : `Periode`
  - `type` : `TypeExamen`
  - `donnees` : `array{intitule: string, date_debut: string, date_fin: string, classes: list<int>, matieres?: list<int>, coefficient?: string, regle_rattrapage?: ?string}`
- Droit : `examens.creer`.
- Refus propres à l’opération : `classes`, `coefficient`, `date_debut`, `date_fin`, `intitule`, `matieres`, `regle_rattrapage`.
- Rend : `Examen`.

#### `Examens\DupliquerExamen`

Repart d’un ancien examen, dans la même année ou une autre. Coefficients et barèmes sont ceux d’aujourd’hui ; les dates des épreuves restent à fixer.

- Données :
  - `source` : `Examen`
  - `periode` : `Periode`
  - `donnees` : `array{intitule: string, date_debut: string, date_fin: string}`
- Droit : `examens.consulter` et `examens.creer`.
- Refus propres à l’opération : `classes`, `date_debut`, `date_fin`, `intitule`.
- Rend : `Examen`.

#### `Examens\EnregistrerEpreuve`

Crée ou modifie une épreuve : matière, classes, date, barème et poids propres.

- Données :
  - `examen` : `Examen`
  - `donnees` : `array{matiere_id?: int, classes?: list<int>, session_examen_id?: ?int, libelle?: string, nature?: string, date?: ?string, heure_debut?: ?string, duree_minutes?: ?int, consignes?: ?string, bareme_id?: int, poids?: string}`
  - `epreuve` : `?Epreuve` (facultatif)
  - `motif` : `?string` (facultatif)
- Droit : `examens.configurer_sessions`, sur toutes les classes de l’examen.
- Refus propres à l’opération : `bareme_id`, `classes`, `consignes`, `date`, `duree_minutes`, `epreuve`, `heure_debut`, `libelle`, `matiere_id`, `nature`, `poids`, `session_examen_id`.
- Rend : `Epreuve`.

#### `Examens\EnregistrerPresences`

Relève présences, absences et dispenses d’une épreuve. Aucune valeur chiffrée n’en est déduite.

- Données :
  - `epreuve` : `Epreuve`
  - `presences` : `array<int, array{statut: string, justification?: ?string}>` — par identifiant de participation ; les élèves absents de la liste ne changent pas
- Droit : `examens.enregistrer_absences`, pour chaque élève de la liste.
- Refus propres à l’opération : `epreuve`, `examen`, `presences`.

#### `Examens\EnregistrerSession`

Crée, modifie ou retire une session. Ses épreuves suivent sa date.

- Données :
  - `examen` : `Examen`
  - `donnees` : `array{libelle: string, date: string, heure_debut?: ?string, heure_fin?: ?string, active?: bool}` — date en AAAA-MM-JJ, heures en HH:MM
  - `session` : `?SessionExamen` (facultatif)
  - `motif` : `?string` (facultatif)
- Droit : `examens.configurer_sessions`, sur toutes les classes de l’examen.
- Refus propres à l’opération : `active`, `date`, `heure_debut`, `heure_fin`, `libelle`.
- Rend : `SessionExamen`.

#### `Examens\EnregistrerTypeExamen`

Crée, modifie ou désactive un modèle d’examen. Les examens déjà créés gardent leurs valeurs.

- Données :
  - `donnees` : `array{code: string, libelle: string, nature?: string, coefficient_defaut?: string, regle_rattrapage_defaut?: ?string, actif?: bool}`
  - `type` : `?TypeExamen` (facultatif)
- Droit : `examens.creer`, sur tout l’établissement.
- Refus propres à l’opération : `actif`, `code`, `coefficient_defaut`, `libelle`, `nature`, `regle_rattrapage_defaut`.
- Rend : `TypeExamen`.

#### `Examens\ModifierExamen`

Change l’intitulé, les dates, le coefficient ou les règles d’un examen.

- Données :
  - `examen` : `Examen`
  - `donnees` : `array<string, mixed>` — seulement les champs à changer
  - `motif` : `?string` (facultatif)
- Droit : `examens.modifier`, sur toutes les classes de l’examen.
- Refus propres à l’opération : `coefficient`, `date_debut`, `date_fin`, `intitule`, `nature`, `note_hors_bareme`, `regle_rattrapage`.
- Rend : `Examen`.

#### `Examens\OrganiserRattrapage`

Organise un rattrapage pour certains élèves, dans tout type d’examen et jamais d’office. La première épreuve reste.

- Données :
  - `initiale` : `Epreuve`
  - `donnees` : `array{participations: list<int>, date: string, heure_debut?: ?string, duree_minutes?: ?int, libelle?: string, nature?: string, consignes?: ?string, bareme_id?: int}` — sans barème : celui de l'épreuve initiale
- Droit : `examens.creer_rattrapage`.
- Refus propres à l’opération : `bareme_id`, `consignes`, `date`, `duree_minutes`, `epreuve`, `examen`, `heure_debut`, `libelle`, `nature`, `participations`, `regle_rattrapage`.
- Rend : `Epreuve`.

#### `Examens\RetirerEpreuve`

Retire une épreuve ou un rattrapage de l’examen ; ses lignes restent dans l’historique.

- Données :
  - `epreuve` : `Epreuve`
  - `motif` : `?string` (facultatif)
- Droit : `examens.configurer_sessions`, sur toutes les classes de l’examen.
- Refus propres à l’opération : `epreuve`.
- Rend : `Epreuve`.

#### `Examens\RetirerParticipant`

Retire un élève de l’examen avec un motif ; la ligne et ses présences restent.

- Données :
  - `participation` : `Participation`
  - `motif` : `string`
- Droit : `examens.definir_participants`.
- Refus propres à l’opération : `eleve`, `motif`.
- Rend : `Participation`.

#### `Examens\ValiderConfiguration`

Valide une configuration complète et établit la liste des participants.

- Données :
  - `examen` : `Examen`
- Droit : `examens.modifier`, sur toutes les classes de l’examen.
- Refus propres à l’opération : `configuration`, `examen`.
- Rend : `Examen`.

### Notes

#### `Notes\ChangerEtatFeuille`

Soumet, renvoie, valide, verrouille ou déverrouille une feuille de notes : un droit par étape.

- Données :
  - `feuille` : `EpreuveClasse`
  - `etat` : `EtatSaisie`
  - `motif` : `?string` (facultatif) — obligatoire pour renvoyer, déverrouiller, ou valider malgré des anomalies
- Droit : un droit par étape : `notes.soumettre`, `notes.controler` (renvoyer une feuille soumise), `notes.valider`, `notes.verrouiller`, `notes.deverrouiller`.
- Refus propres à l’opération : `anomalies`, `configuration`, `feuille`, `motif`, `statut`.
- Rend : `EpreuveClasse`.

#### `Notes\CorrigerNote`

Corrige une note verrouillée, même après la clôture de l'examen. La feuille reste verrouillée.

- Données :
  - `presence` : `ParticipationEpreuve`
  - `valeur` : `string`
  - `motif` : `string`
- Droit : `notes.corriger`.
- Refus propres à l’opération : `note`.
- Rend : `CorrectionNote`.

#### `Notes\EnregistrerAppreciation`

Écrit l'appréciation d'un élève pour un trimestre, dans une matière ou générale. Les anciens textes sont au journal.

- Données :
  - `inscription` : `Inscription`
  - `periode` : `Periode`
  - `matiere` : `?Matiere` — null : appréciation générale
  - `texte` : `string`
- Droit : l’enseignant de la matière (`notes.saisir`), le titulaire pour l’appréciation générale, ou le proviseur.
- Refus propres à l’opération : `eleve`, `matiere`, `periode`.
- Rend : `Appreciation`.

#### `Notes\EnregistrerSuivi`

Retards, absences, félicitations… d'un élève pour une période, selon les rubriques du bulletin. Facultatif.

- Données :
  - `inscription` : `Inscription`
  - `periode` : `Periode`
  - `valeurs` : `array<string, ?string>` — par clé de rubrique
  - `distinctions` : `list<string>` — clés cochées
- Droit : le titulaire de la classe, ou le proviseur (à confirmer, D34).
- Refus propres à l’opération : `distinctions`, `eleve`, `modele`, `periode`, `valeurs`.
- Rend : `SuiviScolaire`.

#### `Notes\SaisirNotes`

Saisit ou modifie les notes d'une feuille avant sa soumission.

- Données :
  - `feuille` : `EpreuveClasse`
  - `notes` : `array<int, ?string>` — par identifiant de participation, virgule ou point ; les élèves absents de la liste ne changent pas
- Droit : `notes.saisir` pour une nouvelle note, `notes.modifier` pour en changer une.
- Refus propres à l’opération : `feuille`, `notes`.

#### `Notes\SignalerAnomalie`

Signale une anomalie sur une feuille, ou sur un de ses élèves, sans changer aucune note.

- Données :
  - `feuille` : `EpreuveClasse`
  - `description` : `string`
  - `presence` : `?ParticipationEpreuve` (facultatif)
- Droit : `notes.signaler_anomalie`.
- Refus propres à l’opération : `eleve`.
- Rend : `AnomalieNote`.

#### `Notes\TraiterAnomalie`

Répond à une anomalie signalée. Le signalement reste.

- Données :
  - `anomalie` : `AnomalieNote`
  - `reponse` : `string`
- Droit : `notes.controler`.
- Refus propres à l’opération : `anomalie`.
- Rend : `AnomalieNote`.

### Résultats

#### `Resultats\CalculerResultats`

Calcule les moyennes d'une classe. Chaque calcul est une nouvelle version.

- Données :
  - `source` : `Examen|Periode|AnneeScolaire`
  - `classe` : `ClasseAnnuelle`
  - `motif` : `?string` (facultatif) — obligatoire si des résultats sont déjà validés ; ils restent officiels jusqu'à la validation des nouveaux
- Droit : `resultats.calculer`.
- Refus propres à l’opération : `calcul`, `classe`, `motif`, `parametres`.
- Rend : `Calcul`.

#### `Resultats\GenererClassement`

Classe les élèves sur leur moyenne officielle validée. Un nouveau classement n'efface pas l'ancien.

- Données :
  - `source` : `Examen|Periode|AnneeScolaire`
  - `perimetre` : `PerimetreClassement`
  - `classe` : `ClasseAnnuelle` — la classe à ranger, ou une classe du niveau ou de la série
  - `matiere` : `?Matiere` (facultatif) — null : moyenne générale
- Droit : `resultats.generer_classements`.
- Refus propres à l’opération : `calcul`, `classe`, `criteres`, `matiere`, `perimetre`.
- Rend : `Classement`.

#### `Resultats\ValiderResultats`

Rend un calcul officiel. La version officielle précédente reste, marquée remplacée.

- Données :
  - `calcul` : `Calcul`
  - `motif` : `?string` (facultatif) — obligatoire si des élèves n'ont pas de moyenne à cause d'une donnée manquante
- Droit : `resultats.valider`.
- Refus propres à l’opération : `calcul`, `examens`, `motif`.
- Rend : `Calcul`.

### Délibérations et passage

#### `Deliberations\DemanderReexamen`

Renvoie une proposition à l'étude au lieu de la valider.

- Données :
  - `decision` : `Decision`
  - `motif` : `string`
- Droit : `deliberations.valider`.
- Refus propres à l’opération : `decision`, `motif`.
- Rend : `Decision`.

#### `Deliberations\EnregistrerTypeDecision`

Crée ou modifie une décision de l'école.

- Données :
  - `donnees` : `array{libelle: string, effet: string, justification_obligatoire?: bool, ordre?: int, active?: bool}`
  - `type` : `?TypeDecision` (facultatif)
- Droit : `configuration.modifier_parametres`, sur tout l’établissement.
- Refus propres à l’opération : `active`, `effet`, `justification_obligatoire`, `libelle`, `ordre`.
- Rend : `TypeDecision`.

#### `Deliberations\EssayerProgression`

Essaie des règles sur des résultats annuels existants, sans rien enregistrer.

- Données :
  - `version` : `VersionProgression`
  - `calcul` : `Calcul`
- Droit : `configuration.modifier_parametres` et `resultats.consulter`, sur tout l’établissement.
- Refus propres à l’opération : `calcul`, `classement`.
- Rend : `Collection` (Collection<int, array{resultat: Resultat, regle: ?RegleProgression, explication: ?list<array<string, mixed>>}>).

#### `Deliberations\ModifierDecisionValidee`

Change une décision validée, avec un motif, tant que la nouvelle inscription n'est pas validée.

- Données :
  - `decision` : `Decision`
  - `type` : `TypeDecision`
  - `donnees` : `array{niveau_vise_id?: ?int, serie_visee_id?: ?int, motif: string}`
- Droit : `deliberations.modifier_decision`.
- Refus propres à l’opération : `decision`, `inscription`.
- Rend : `Decision`.

#### `Deliberations\PreparerDeliberation`

Réunit les résultats annuels d'une classe et propose une décision par élève. On peut la refaire : les décisions validées ne bougent pas, les choix déjà faits restent.

- Données :
  - `classe` : `ClasseAnnuelle`
- Droit : `deliberations.preparer`.
- Refus propres à l’opération : `calcul`, `classement`, `progression`.
- Rend : `Deliberation`.

#### `Deliberations\PreparerInscriptions`

Prépare les inscriptions de l'année suivante à partir des décisions validées. La classe reste à choisir, et l'ancienne inscription ne change pas.

- Données :
  - `deliberation` : `Deliberation`
- Droit : `eleves.creer`.
- Refus propres à l’opération : `annee`.
- Rend : `Collection` (Collection<int, Inscription> inscriptions créées ; relancer ne prépare que celles qui manquent).

#### `Deliberations\PreparerProgression`

Prépare une version des règles de passage et du parcours : tout vient de l'école, rien du code. Elle ne sert qu'après ValiderParametres.

- Données :
  - `donnees` : `array<string, mixed>` — « valeur_comparee » ; « regles », dans l'ordre : {niveau_id?, serie_id?, type_decision_id,                                         conditions: liste de {mesure, comparaison, valeur, matiere_id?, numero_periode?, seuil?}} ;                                         « parcours » : {niveau_id, serie_id?, niveau_suivant_id?, serie_suivante_id?}, sans suite = fin de scolarité
- Droit : `configuration.modifier_parametres`, sur tout l’établissement.
- Refus propres à l’opération : `parcours`, `regles`, `valeur_comparee`.
- Rend : `VersionProgression`.

#### `Deliberations\ProposerDecision`

Propose une autre décision que la plateforme. Elle attend la validation du proviseur.

- Données :
  - `decision` : `Decision`
  - `type` : `TypeDecision`
  - `donnees` : `array{niveau_vise_id?: ?int, serie_visee_id?: ?int, motif?: ?string}` (facultatif)
- Droit : `deliberations.proposer`.
- Refus propres à l’opération : `decision`.
- Rend : `Decision`.

#### `Deliberations\ValiderDeliberation`

Rend définitives les décisions d'une classe, ou de quelques élèves.

- Données :
  - `deliberation` : `Deliberation`
  - `choix` : `array<int, array{type_decision_id?: ?int, niveau_vise_id?: ?int, serie_visee_id?: ?int, motif?: ?string}>` (facultatif) — par décision ; absente : la proposition est confirmée
  - `seulement` : `?list<int>` (facultatif) — décisions à valider ; null : toutes celles qui restent
- Droit : `deliberations.valider`.
- Refus propres à l’opération : `decisions`.
- Rend : `Deliberation`.

### Documents et exports

#### `Documents\EnregistrerModele`

Règle l'intitulé, le signataire et les mentions d'un type de document. Chaque changement est une nouvelle version ; les documents déjà produits gardent la leur.

- Données :
  - `type` : `TypeDocument`
  - `donnees` : `array{intitule: string, signataire_fonction?: ?string, signataire_nom?: ?string, mentions?: ?string}`
- Droit : `documents.modifier_modeles`, sur tout l’établissement.
- Refus propres à l’opération : `intitule`, `mentions`, `signataire_fonction`, `signataire_nom`, `type`.
- Rend : `ModeleDocument`.

#### `Documents\EnregistrerModeleBulletin`

Enregistre le modèle du bulletin réglé dans l'éditeur. Chaque enregistrement est une nouvelle version ; les bulletins déjà produits gardent la leur.

- Données :
  - `donnees` : `array{intitule: string, signataire_fonction?: ?string, signataire_nom?: ?string, mise: array<string, mixed>}`
- Droit : `configuration.configurer_bulletins`, sur tout l’établissement.
- Refus propres à l’opération : `intitule`, `mise`, `mise.blocs`, `mise.colonnes`, `mise.couleur`, `mise.distinctions`, `mise.groupes`, `mise.rubriques`, `mise.seuils`, `signataire_fonction`, `signataire_nom`.
- Rend : `ModeleDocument`.

#### `Documents\ExporterClassement`

Classement d’une classe, d’un niveau ou d’une série.

- Données :
  - `classement` : `Classement`
  - `format` : `FormatExport`
- Droit : `documents.generer_listes` et `resultats.consulter_classements`.
- Rend : `Fichier`.

#### `Documents\ExporterListeEleves`

Liste des élèves inscrits dans une classe.

- Données :
  - `classe` : `ClasseAnnuelle`
  - `format` : `FormatExport`
- Droit : `documents.generer_listes` et `eleves.consulter`.
- Rend : `Fichier`.

#### `Documents\ExporterNotes`

Notes validées d’une classe, pour un examen ou une période, dans une matière ou toutes.

- Données :
  - `source` : `Examen|Periode`
  - `classe` : `ClasseAnnuelle`
  - `matiere` : `?Matiere`
  - `format` : `FormatExport`
- Droit : `documents.generer_listes`.
- Refus propres à l’opération : `classe`, `notes`.
- Rend : `Fichier`.

#### `Documents\ExporterRecapitulatif`

Moyennes validées de toute une classe.

- Données :
  - `calcul` : `Calcul`
  - `format` : `FormatExport`
- Droit : `resultats.consulter` et `resultats.exporter`.
- Refus propres à l’opération : `calcul`.
- Rend : `Fichier`.

#### `Documents\GenererBulletins`

Produit les bulletins d'une classe ou d'un élève pour un trimestre ou un semestre, avec le modèle de l'école. Un bulletin inchangé n'est pas refait ; sinon une version s'ajoute.

- Données :
  - `periode` : `Periode`
  - `classe` : `ClasseAnnuelle`
  - `eleve` : `?Inscription` (facultatif)
- Droit : `documents.generer_bulletins`.
- Rend : `Collection` (Collection<int, Document> bulletins à jour, un par élève que ce compte peut atteindre).

#### `Documents\GenererReleves`

Produit les relevés de notes d'une classe ou d'un élève, pour une période ou une année. Un relevé inchangé n'est pas refait ; s'il change, une nouvelle version s'ajoute et l'ancienne reste. Une année clôturée garde ses relevés possibles : rien de ses données scolaires n'est modifié.

- Données :
  - `source` : `Periode|AnneeScolaire`
  - `classe` : `ClasseAnnuelle`
  - `eleve` : `?Inscription` (facultatif)
- Droit : `documents.generer_releves`.
- Rend : `Collection` (Collection<int, Document> relevés à jour, un par élève que ce compte peut atteindre).

#### `Documents\TelechargerBulletins`

Bulletins en PDF, un élève par page, à partir du contenu figé.

- Données :
  - `ids` : `list<int>`
- Droit : `documents.generer_bulletins`.
- Rend : `Fichier`.

#### `Documents\TelechargerReleves`

Relevés en PDF, un par page, à partir du contenu figé.

- Données :
  - `ids` : `list<int>`
- Droit : `documents.generer_releves`.
- Rend : `Fichier`.

### Publication

#### `Publication\ChangerEtatPublication`

Suspend, retire ou reprend une publication. Les résultats et les versions restent. Possible aussi pour une année clôturée : cacher une erreur ne modifie aucune donnée scolaire.

- Données :
  - `publication` : `PublicationClasse`
  - `vers` : `EtatPublication`
  - `motif` : `?string` (facultatif)
- Droit : `publications.suspendre`, `publications.retirer`, ou `publications.publier` pour reprendre.
- Refus propres à l’opération : `calcul`, `motif`, `statut`.
- Rend : `PublicationClasse`.

#### `Publication\DemanderCorrection`

Ouvre la procédure de correction d'une note publiée. Rien ne change avant la réponse.

- Données :
  - `presence` : `ParticipationEpreuve`
  - `valeur` : `string`
  - `motif` : `string`
- Droit : `archives.corriger`.
- Refus propres à l’opération : `eleve`, `motif`, `note`, `valeur`.
- Rend : `DemandeCorrection`.

#### `Publication\PreparerPublication`

Montre ce qui bloque et ce qui mérite attention, sans rien publier.

- Données :
  - `source` : `Examen|Periode|AnneeScolaire`
  - `classes` : `list<int>`
  - `options` : `array{avec_rang?: bool, avec_decision?: bool, inscriptions?: ?list<int>}` (facultatif)
- Droit : `publications.preparer` ou `publications.controler`.
- Rend : `Collection` (Collection<int, ControlePublication>).

#### `Publication\PublierResultats`

Publie des résultats validés, ou leur nouvelle version après une correction. Une seule classe bloquée, et rien n'est publié.

- Données :
  - `source` : `Examen|Periode|AnneeScolaire`
  - `classes` : `list<int>`
  - `options` : `array{avec_rang?: bool, avec_decision?: bool, inscriptions?: ?list<int>}` (facultatif)
- Droit : `publications.publier`.
- Refus propres à l’opération : `classes`.
- Rend : `Publication`.

#### `Publication\TelechargerBulletinPublie`

L'élève et ses parents téléchargent le bulletin publié. Un bulletin parle aussi du rang, de la décision, des autres périodes et de l'année : ce que l'école n'a pas publié en est retiré.

- Données :
  - `id` : `int`
- Droit : `documents.consulter_les_siens` (élève) ou `documents.consulter_enfants` (parent).
- Refus propres à l’opération : `document`.
- Rend : `Fichier`.

#### `Publication\TelechargerRelevePublie`

L'élève et ses parents téléchargent le relevé publié, sans le rang si l'école ne l'a pas publié.

- Données :
  - `id` : `int`
- Droit : `documents.consulter_les_siens` (élève) ou `documents.consulter_enfants` (parent).
- Refus propres à l’opération : `document`.
- Rend : `Fichier`.

#### `Publication\TraiterCorrection`

Accepte ou refuse une demande de correction. Acceptée, la note change ; il reste à refaire le calcul, à le valider et à publier la nouvelle version.

- Données :
  - `demande` : `DemandeCorrection`
  - `accepter` : `bool`
  - `motifRefus` : `?string` (facultatif)
- Droit : `notes.corriger`.
- Refus propres à l’opération : `demande`, `motif`.
- Rend : `DemandeCorrection`.

### Notifications

#### `Notifications\ReglerNotification`

Choisit quel événement prévient qui.

- Données :
  - `evenement` : `Declencheur`
  - `destinataire` : `Destinataire`
  - `actif` : `bool`
  - `canal` : `Canal` (facultatif)
- Droit : `notifications.configurer`, sur tout l’établissement.
- Refus propres à l’opération : `canal`.
- Rend : `ParametreNotification`.

### Statistiques

#### `Statistiques\PreparerReglageStatistiques`

Prépare le seuil de réussite et les tranches ; ils servent après ValiderParametres.

- Données :
  - `donnees` : `array<string, mixed>` — base, seuil_reussite (vide : pas de taux), tranches : bornes croissantes de 0 à la base
- Droit : `configuration.modifier_parametres`, sur tout l’établissement.
- Refus propres à l’opération : `base`, `seuil_reussite`, `tranches`.
- Rend : `ReglageStatistiques`.

### Sauvegardes

#### `Sauvegardes\DeclencherSauvegarde`

Sauvegarde demandée par une personne.

- Droit : `sauvegardes.declencher`, sur tout l’établissement.
- Refus propres à l’opération : `sauvegarde`.
- Rend : `Sauvegarde`.

#### `Sauvegardes\ReglerSauvegardes`

Règle l'heure, le nombre gardé et les opérations sauvegardées avant.

- Données :
  - `donnees` : `array<string, mixed>` — actives, heure (HH:MM), nombre_gardees, operations
- Droit : `configuration.modifier_parametres`, sur tout l’établissement.
- Refus propres à l’opération : `actives`, `heure`, `nombre_gardees`, `operations`.
- Rend : `ReglageSauvegarde`.

#### `Sauvegardes\RestaurerSauvegarde`

Restaure une sauvegarde : tout ce qui a été saisi depuis est perdu. Le droit ne vient d'aucun profil : il s'accorde sur le serveur, à une personne.

- Données :
  - `sauvegarde` : `Sauvegarde`
  - `motDePasse` : `string`
  - `motif` : `string`
- Droit : `sauvegardes.restaurer`, sur tout l’établissement.
- Refus propres à l’opération : `mot_de_passe`, `motif`, `sauvegarde`.
- Rend : `Restauration`.

#### `Sauvegardes\VerifierSauvegarde`

Relit une sauvegarde de bout en bout.

- Données :
  - `sauvegarde` : `Sauvegarde`
- Droit : `sauvegardes.verifier`, sur tout l’établissement.
- Refus propres à l’opération : `sauvegarde`.
- Rend : `bool` (vrai : elle peut être restaurée).

## 8. Commandes du serveur

| Commande | Rôle |
|---|---|
| `php artisan plateforme:creer-proviseur` | Crée le premier compte proviseur |
| `php artisan sauvegardes:creer-cle` | Crée la clé de chiffrement, une seule fois |
| `php artisan sauvegardes:autoriser-restauration {identifiant} {--retirer}` | Donne ou retire le droit de restaurer |
| `php artisan sauvegardes:automatique` | Sauvegarde du jour ; lancée par la tâche planifiée |
| `php artisan sauvegardes:restaurer {fichier}` | Restaure depuis le serveur ([notice](restauration.md)) |
