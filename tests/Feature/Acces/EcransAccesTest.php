<?php

namespace Tests\Feature\Acces;

use Tests\TestCase;

/**
 * Maquettes d'accès (lot 0) : connexion, mot de passe oublié, lien envoyé.
 * Ces tests vérifient l'affichage et la validation, pas l'authentification (lot 1, SEC-001).
 */
class EcransAccesTest extends TestCase
{
    public function test_la_page_de_connexion_s_affiche(): void
    {
        $this->get(route('connexion'))
            ->assertOk()
            ->assertSee('Adresse e-mail')
            ->assertSee('Mot de passe oublié ?')
            ->assertSee('Se connecter');
    }

    public function test_la_connexion_exige_un_e_mail_valide_et_un_mot_de_passe(): void
    {
        $this->from(route('connexion'))
            ->post(route('connexion.store'), ['email' => 'pas-un-email', 'password' => ''])
            ->assertRedirect(route('connexion'))
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_la_connexion_valide_mene_au_choix_de_l_espace(): void
    {
        $this->post(route('connexion.store'), ['email' => 'marie@example.test', 'password' => 'secret'])
            ->assertRedirect(route('espaces'));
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
            ->post(route('connexion.store'), ['email' => '', 'password' => ''])
            ->assertSee('aria-describedby="email-erreur"', false)
            ->assertSee('id="email-erreur"', false)
            ->assertSee('aria-describedby="password-erreur"', false)
            ->assertSee('id="password-erreur"', false);
    }

    public function test_l_etat_refuse_utilise_la_meme_page_de_connexion(): void
    {
        $this->get(route('connexion.erreur'))
            ->assertOk()
            ->assertSee('Adresse e-mail ou mot de passe incorrect.')
            ->assertSee(route('mot-de-passe.oublie'));
    }
}
