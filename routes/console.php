<?php

use Illuminate\Support\Facades\Schedule;

// Le serveur doit lancer « php artisan schedule:run » chaque minute (F-SAU-001, docs/restauration.md).
Schedule::command('sauvegardes:automatique')->everyFifteenMinutes()->withoutOverlapping(60);
