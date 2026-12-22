<?php

namespace Tests\Feature\Acces;

use App\Actions\Administration\Comptes\ReinitialiserAcces;
use App\Enums\StatutCompte;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Mot de passe provisoire et mot de passe oublié (F-ADM-002, MCD Q2). */
class MotDePasseTest extends TestCase
{
    use RefreshDatabase;

    private const NOUVEAU = ['password' => 'un-nouveau-secret', 'password_confirmation' => 'un-nouveau-secret'];

    public function test_un_mot_de_passe_provisoire_doit_etre_change_avant_tout(): void
    {
        $compte = $this->connecter('enseignant');
        $compte->forceFill(['doit_changer_mot_de_passe' => true])->save();

        $this->get(route('espaces'))->assertRedirect(route('mot-de-passe.premier'));
        $this->get(route('enseignant.classes.index'))->assertRedirect(route('mot-de-passe.premier'));
        $this->get(route('mot-de-passe.premier'))->assertOk()->assertSee('provisoire');

        $this->post(route('mot-de-passe.premier.store'), ['password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors('password');
        $this->post(route('mot-de-passe.premier.store'), ['password' => 'un-secret-a', 'password_confirmation' => 'un-secret-b'])
            ->assertSessionHasErrors('password');

        $this->post(route('mot-de-passe.premier.store'), self::NOUVEAU)->assertRedirect();
        $this->get(route('enseignant.classes.index'))->assertOk();
        $this->assertFalse($compte->fresh()->doit_changer_mot_de_passe);
        $this->assertDatabaseHas('journaux_audit', ['operation' => 'utilisateurs.choisir_mot_de_passe']);
    }

    /** Sans mot de passe provisoire, cette page ne permet pas de changer le mot de passe d'une session laissée ouverte. */
    public function test_la_page_ne_sert_qu_au_mot_de_passe_provisoire(): void
    {
        $compte = $this->connecter('enseignant');

        $this->get(route('mot-de-passe.premier'))->assertRedirect(route('espaces'));
        $this->post(route('mot-de-passe.premier.store'), self::NOUVEAU);

        $this->assertTrue(Hash::check('password', $compte->fresh()->password));
    }

    public function test_reinitialiser_un_acces_ferme_les_sessions_ouvertes(): void
    {
        $compte = User::factory()->create(['identifiant' => 'komi'])->assignRole(Role::findOrCreate('eleve', 'web'));
        $this->post(route('connexion.store'), ['identifiant' => 'komi', 'password' => 'password']);
        $this->get(route('mot-de-passe.premier'));
        $this->assertAuthenticated();

        app(ReinitialiserAcces::class)->executer(User::factory()->create(), $compte);
        $this->app['auth']->forgetGuards();

        $this->get(route('espaces'))->assertRedirect(route('connexion'));
        $this->assertGuest();
    }

    public function test_le_lien_recu_permet_de_choisir_un_mot_de_passe_une_seule_fois(): void
    {
        Notification::fake();
        $compte = User::factory()->create(['email' => 'marie@example.test']);
        $this->post(route('mot-de-passe.envoyer'), ['email' => $compte->email])->assertRedirect(route('mot-de-passe.envoye'));

        $lien = null;
        Notification::assertSentTo($compte, ResetPassword::class, function (ResetPassword $n) use ($compte, &$lien): bool {
            $courriel = $n->toMail($compte);
            $lien = $courriel->actionUrl;
            $this->assertStringNotContainsString('Regards', (string) $courriel->render());
            $this->assertStringNotContainsString('trouble clicking', (string) $courriel->render());

            return true;
        });

        $this->get($lien)->assertOk()->assertSee('Nouveau mot de passe');
        $jeton = basename(parse_url($lien, PHP_URL_PATH));
        $envoi = [...self::NOUVEAU, 'jeton' => $jeton, 'email' => $compte->email];

        $this->post(route('mot-de-passe.enregistrer'), $envoi)->assertRedirect(route('connexion'));
        $this->assertTrue(Hash::check(self::NOUVEAU['password'], $compte->fresh()->password));

        $this->assertDatabaseHas('journaux_connexions', ['user_id' => $compte->id, 'evenement' => 'mot_de_passe_reinitialise']);

        $this->get($lien)->assertStatus(410)->assertSee('Lien expiré');
        $this->post(route('mot-de-passe.enregistrer'), $envoi)->assertStatus(410);
    }

    public function test_un_lien_expire_ou_un_compte_desactive_est_refuse(): void
    {
        $compte = User::factory()->create(['email' => 'marie@example.test']);
        $jeton = Password::createToken($compte);
        $adresse = route('mot-de-passe.nouveau', ['jeton' => $jeton, 'email' => $compte->email]);

        $compte->forceFill(['statut' => StatutCompte::Desactive])->save();
        $this->get($adresse)->assertStatus(410);
        $this->post(route('mot-de-passe.enregistrer'), [...self::NOUVEAU, 'jeton' => $jeton, 'email' => $compte->email])->assertStatus(410);

        $compte->forceFill(['statut' => StatutCompte::Actif])->save();
        $this->get($adresse)->assertOk();
        $this->travel(61)->minutes();
        $this->get($adresse)->assertStatus(410);
    }

    public function test_la_reponse_ne_revele_pas_si_le_compte_existe(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'coupe@example.test', 'statut' => StatutCompte::Desactive]);

        foreach (['inconnu@example.test', 'coupe@example.test'] as $email) {
            $this->post(route('mot-de-passe.envoyer'), ['email' => $email])
                ->assertSessionHasNoErrors()->assertRedirect(route('mot-de-passe.envoye'));
        }

        Notification::assertNothingSent();
    }
}
