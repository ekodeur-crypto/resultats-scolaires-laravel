<?php

/*
| Sauvegardes (F-SAU-001 à 006, décision 0016). L'heure et le nombre gardé se règlent dans la plateforme ;
| ici, seulement ce qui dépend du serveur.
*/
return [

    // Clé de chiffrement, créée par « php artisan sauvegardes:creer-cle ». Perdue, les sauvegardes sont illisibles.
    'cle' => env('SAUVEGARDE_CLE'),

    // Disque de config/filesystems.php où ranger les fichiers.
    'disque' => env('SAUVEGARDE_DISQUE', 'sauvegardes'),

    // Le serveur confirme que ce disque est hors du système principal (RB-SAU-003).
    'emplacement_separe' => (bool) env('SAUVEGARDE_EMPLACEMENT_SEPARE', false),

];
