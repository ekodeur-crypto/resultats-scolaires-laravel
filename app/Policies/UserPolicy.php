<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Autorisation\Autorisation;

/**
 * Comptes utilisateurs (F-ADM-002, MP-001 § 3.1). Agir sur un compte d'administration demande en plus le droit
 * d'en créer un : sinon, réinitialiser l'accès du proviseur suffirait pour prendre sa place (AUT-009).
 */
class UserPolicy
{
    public function consulter(User $auteur, User $compte): bool
    {
        return Autorisation::peut($auteur, 'utilisateurs.consulter', $compte);
    }

    public function modifier(User $auteur, User $compte): bool
    {
        return $this->agir($auteur, 'utilisateurs.modifier', $compte);
    }

    /** Activer, désactiver ou suspendre, sauf son propre compte. */
    public function changerStatut(User $auteur, User $compte): bool
    {
        return ! $auteur->is($compte) && $this->agir($auteur, 'utilisateurs.desactiver', $compte);
    }

    public function reinitialiser(User $auteur, User $compte): bool
    {
        return ! $auteur->is($compte) && $this->agir($auteur, 'utilisateurs.reinitialiser_acces', $compte);
    }

    private function agir(User $auteur, string $permission, User $compte): bool
    {
        return Autorisation::peut($auteur, $permission, $compte)
            && (! $compte->estAdministratif() || Autorisation::peut($auteur, 'utilisateurs.creer_administrateur', $compte));
    }
}
