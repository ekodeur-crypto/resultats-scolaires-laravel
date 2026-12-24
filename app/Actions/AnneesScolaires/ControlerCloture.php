<?php

namespace App\Actions\AnneesScolaires;

use App\Models\AnneeScolaire;
use App\Models\User;
use App\Support\AnneesScolaires\ControleCloture;
use App\Support\Autorisation\Autorisation;

/** Montre où en est une année avant sa clôture, sans rien changer (F-ANN-005). */
final class ControlerCloture
{
    public function executer(User $auteur, AnneeScolaire $annee): ControleCloture
    {
        // Le contrôle nomme toutes les classes : il demande un droit sur tout l'établissement.
        Autorisation::exigerPartout($auteur, 'annees.controler_cloture');

        return ControleCloture::lire($annee);
    }
}
