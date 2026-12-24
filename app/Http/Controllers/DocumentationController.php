<?php

namespace App\Http\Controllers;

use App\Support\Documentation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Documentation de la plateforme, limitée aux guides du compte connecté (App\Support\Documentation). */
class DocumentationController extends Controller
{
    /** Sans recherche, ouvre la première page ; avec `q`, montre les résultats. */
    public function index(Request $request): View|RedirectResponse
    {
        $compte = $request->user();
        abort_unless(Documentation::autorise($compte, 'fonctionnement'), 403);

        $recherche = Str::limit(trim($request->string('q')->toString()), 100, '');

        if ($recherche === '') {
            return redirect()->route('documentation.page', 'fonctionnement');
        }

        return view('documentation.recherche', [
            'menu' => Documentation::menu($compte),
            'recherche' => $recherche,
            'resultats' => Documentation::chercher($compte, $recherche),
        ]);
    }

    public function show(Request $request, string $page): View
    {
        abort_unless(Documentation::existe($page), 404);
        abort_unless(Documentation::autorise($request->user(), $page), 403);

        return view('documentation.page', [
            'menu' => Documentation::menu($request->user()),
            'page' => $page,
            'contenu' => Documentation::lire($request->user(), $page),
        ]);
    }
}
