<?php

namespace App\Actions\Publication;

use App\Actions\Concerns\ChoisitPublication;
use App\Models\AnneeScolaire;
use App\Models\Examen;
use App\Models\Periode;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Publication\ControlePublication;
use Illuminate\Support\Collection;

/** Montre ce qui bloque et ce qui mérite attention, sans rien publier (F-PUB-001, F-PUB-002, F-PUB-005). */
final class PreparerPublication
{
    use ChoisitPublication;

    /**
     * @param  list<int>  $classes
     * @param  array{avec_rang?: bool, avec_decision?: bool, inscriptions?: ?list<int>}  $options
     * @return Collection<int, ControlePublication>
     */
    public function executer(User $auteur, Examen|Periode|AnneeScolaire $source, array $classes, array $options = []): Collection
    {
        $permission = Autorisation::peut($auteur, 'publications.preparer') ? 'publications.preparer' : 'publications.controler';

        return $this->controler($auteur, $permission, $source, $classes, $options);
    }
}
