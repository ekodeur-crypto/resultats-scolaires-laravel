# Sauvegardes et restauration — notice pour le serveur

Pour la personne qui gère le serveur. Références : F-SAU-001 à 006, RB-SAU-001 à 006, MP-001 § 9, décision 0016.

## 1. À faire une seule fois

1. Créer la clé : `php artisan sauvegardes:creer-cle`.
2. **Copier la ligne `SAUVEGARDE_CLE` du fichier `.env` dans un endroit sûr, hors du serveur.** Sans elle, aucune
   sauvegarde ne pourra être relue.
3. Choisir un emplacement distinct du serveur principal (disque monté, autre machine) : `SAUVEGARDE_DOSSIER=/chemin`,
   puis `SAUVEGARDE_EMPLACEMENT_SEPARE=true`.
4. Ajouter la tâche planifiée : `* * * * * cd /chemin/du/projet && php artisan schedule:run >> /dev/null 2>&1`.
5. Contrôler le lendemain que la sauvegarde de la nuit est au registre, réussie.

L'extension PHP `sodium` est nécessaire.

## 2. Donner ou retirer le droit de restaurer

```sh
php artisan sauvegardes:autoriser-restauration identifiant
php artisan sauvegardes:autoriser-restauration identifiant --retirer
```

Le compte doit avoir le profil proviseur (MP-001 § 3.17). Personne n'a ce droit au départ.

## 3. La plateforme s'ouvre encore

La personne autorisée restaure depuis la plateforme (une fois l'écran branché), avec un motif et son mot de passe. Ou, sur
le serveur : `php artisan sauvegardes:restaurer nom-de-la-sauvegarde`.

- Tout ce qui a été saisi depuis la sauvegarde est perdu. Une copie de l'état actuel est faite juste avant.
- Les journaux et les registres ne reviennent pas en arrière.
- Un compte créé depuis reste, désactivé ; un compte coupé depuis reste coupé.
- **Les rôles et les permissions redeviennent ceux de la sauvegarde** : revoir ceux qui ont changé depuis.
- Les mots de passe redeviennent ceux de la sauvegarde. Tout le monde se reconnecte.

Si le fichier a été retiré ou perdu, donner le chemin d'une copie gardée ailleurs :
`php artisan sauvegardes:restaurer /chemin/de/la/copie`. Une copie se reconnaît à son contenu, pas à son nom ; si elle
est au registre, son fichier est remis à sa place et les journaux restent.

## 4. Le serveur est perdu

1. Installer la **même version** du projet, avec le même `.env` (dont `SAUVEGARDE_CLE`) et une base vide.
2. `php artisan migrate`
3. `php artisan sauvegardes:restaurer /chemin/du/fichier.sauvegarde`

Le fichier n'est pas au registre de cette base : il remplace tout, journaux compris.

## 5. « Cette sauvegarde vient d'une autre version »

Remettre le code à la version du jour de la sauvegarde sur une base vide, restaurer (§ 4), puis revenir à la version
actuelle et lancer `php artisan migrate`.

## 6. La plateforme reste fermée après un arrêt brutal

`php artisan up`. Les données n'ont pas changé : le remplacement se fait en une seule fois ou pas du tout.
