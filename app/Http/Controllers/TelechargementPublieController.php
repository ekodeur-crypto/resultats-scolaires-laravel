<?php

namespace App\Http\Controllers;

use App\Actions\Publication\TelechargerBulletinPublie;
use App\Actions\Publication\TelechargerRelevePublie;
use Illuminate\Http\Response;

/** Bulletin ou relevé publié, pour l'élève et ses parents : les droits sont contrôlés par l'opération (RB-DOC-006). */
class TelechargementPublieController extends Controller
{
    public function __invoke(string $type, string $resultat, TelechargerBulletinPublie $bulletin, TelechargerRelevePublie $releve): Response
    {
        return ($type === 'bulletin' ? $bulletin : $releve)->executer(auth()->user(), (int) $resultat)->reponse();
    }
}
