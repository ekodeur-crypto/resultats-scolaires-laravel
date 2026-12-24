<?php

namespace App\Actions\Sauvegardes;

use App\Actions\Concerns\RefuseOperation;
use App\Enums\ResultatOperation;
use App\Models\Sauvegarde;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use App\Support\Sauvegardes\Fabrique;

/** Relit une sauvegarde de bout en bout (F-SAU-004, RB-SAU-004). */
final class VerifierSauvegarde
{
    use RefuseOperation;

    /** @return bool vrai : elle peut être restaurée */
    public function executer(User $auteur, Sauvegarde $sauvegarde): bool
    {
        Autorisation::exigerPartout($auteur, 'sauvegardes.verifier');

        if ($sauvegarde->fichier === null || $sauvegarde->retiree_le !== null) {
            $this->refuser('sauvegarde', 'Le fichier de cette sauvegarde n’est plus gardé.');
        }

        $bonne = Fabrique::controler($sauvegarde);
        Journal::operation('sauvegardes.verifier', "sauvegarde:{$sauvegarde->id}", $auteur, resultat: $bonne ? ResultatOperation::Reussi : ResultatOperation::Echoue);

        return $bonne;
    }
}
