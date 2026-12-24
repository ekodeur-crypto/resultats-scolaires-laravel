<?php

namespace App\Actions\Sauvegardes;

use App\Actions\Concerns\RefuseOperation;
use App\Enums\OrigineSauvegarde;
use App\Models\Sauvegarde;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Sauvegardes\Fabrique;

/** Sauvegarde demandée par une personne (F-SAU-002, MP-001 § 3.17). */
final class DeclencherSauvegarde
{
    use RefuseOperation;

    public function executer(User $auteur): Sauvegarde
    {
        Autorisation::exigerPartout($auteur, 'sauvegardes.declencher');
        $sauvegarde = Fabrique::creer(OrigineSauvegarde::Manuelle, $auteur);

        return $sauvegarde->utilisable() ? $sauvegarde : $this->refuser('sauvegarde', "La sauvegarde a échoué. {$sauvegarde->erreur}");
    }
}
