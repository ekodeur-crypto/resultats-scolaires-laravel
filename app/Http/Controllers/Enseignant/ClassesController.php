<?php

namespace App\Http\Controllers\Enseignant;

use App\Enums\StatutExamen;
use App\Http\Controllers\Controller;
use App\Models\EpreuveClasse;
use App\Support\Autorisation\Autorisation;
use Illuminate\Contracts\View\View;

/** « Mes classes » : les feuilles de notes des examens ouverts, dans le périmètre du compte (SEC-003). */
class ClassesController extends Controller
{
    public function __invoke(): View
    {
                $feuilles = Autorisation::limiter(EpreuveClasse::query(), auth()->user(), 'notes.saisir')
            ->where('active', true)
            ->whereHas('examen', fn ($q) => $q->where('statut', StatutExamen::Ouvert))
            ->with(['examen', 'classeAnnuelle', 'matiere'])
            ->get()->sortBy(fn (EpreuveClasse $f): string => $f->classeAnnuelle->libelle.$f->matiere->libelle);

        return view('espaces.enseignant.classes.index', ['feuilles' => $feuilles]);
    }
}
