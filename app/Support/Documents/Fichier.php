<?php

namespace App\Support\Documents;

use App\Enums\FormatExport;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Fichier prêt à télécharger. */
final readonly class Fichier
{
    public string $nom;

    public function __construct(string $nom, public FormatExport $format, public string $contenu)
    {
        $this->nom = Str::slug($nom).'.'.$format->value;
    }

    /** Données scolaires : aucun cache partagé ne doit les garder. */
    public function reponse(): Response
    {
        return new Response($this->contenu, 200, [
            'Content-Type' => $this->format->mime(),
            'Content-Disposition' => 'attachment; filename="'.$this->nom.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
