<?php

namespace Tests\Feature\Acces;

use Tests\TestCase;

/**
 * Écrans d'accès : affichage et validation des formulaires. L'authentification est dans ConnexionTest.
 */
class EcransAccesTest extends TestCase
{
    public function test_la_page_de_connexion_s_affiche(): void
    {
        $this->get(route('connexion'))
            ->assertOk()
            ->assertSee('Identifiant')
            ->assertSee('Mot de passe oublié ?')
            ->assertSee('Se connecter');
    }

    public function test_la_connexion_exige_un_identifiant_et_un_mot_de_passe(): void
    {
        $this->from(route('connexion'))
            ->post(route('connexion.store'), ['identifiant' => '', 'password' => ''])
            ->assertRedirect(route('connexion'))
            ->assertSessionHasErrors(['identifiant', 'password']);
    }

    public function test_la_page_mot_de_passe_oublie_s_affiche(): void
    {
        $this->get(route('mot-de-passe.oublie'))
            ->assertOk()
            ->assertSee('Mot de passe oublié')
            ->assertSee('Envoyer le lien');
    }

    public function test_le_mot_de_passe_oublie_exige_un_e_mail_valide(): void
    {
        $this->from(route('mot-de-passe.oublie'))
            ->post(route('mot-de-passe.envoyer'), ['email' => ''])
            ->assertRedirect(route('mot-de-passe.oublie'))
            ->assertSessionHasErrors('email');
    }

    public function test_le_lien_envoye_affiche_l_adresse_saisie(): void
    {
        $this->post(route('mot-de-passe.envoyer'), ['email' => 'marie@example.test'])
            ->assertRedirect(route('mot-de-passe.envoye'));

        $this->get(route('mot-de-passe.envoye'))
            ->assertOk()
            ->assertSee('Lien envoyé')
            ->assertSee('marie@example.test');
    }

    public function test_le_lien_envoye_ouvert_directement_renvoie_au_formulaire(): void
    {
        $this->get(route('mot-de-passe.envoye'))
            ->assertRedirect(route('mot-de-passe.oublie'));
    }

    public function test_les_erreurs_sont_reliees_aux_champs(): void
    {
        $this->followingRedirects()
            ->from(route('connexion'))
            ->post(route('connexion.store'), ['identifiant' => '', 'password' => ''])
            ->assertSee('aria-describedby="identifiant-erreur"', false)
            ->assertSee('id="identifiant-erreur"', false)
            ->assertSee('aria-describedby="password-erreur"', false)
            ->assertSee('id="password-erreur"', false);
    }
}
