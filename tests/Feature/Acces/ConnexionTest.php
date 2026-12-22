<?php

namespace Tests\Feature\Acces;

use App\Enums\EvenementConnexion;
use App\Enums\StatutCompte;
use App\Models\JournalConnexion;
use App\Models\ProfilAdministratif;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Connexion par identifiant, journal, blocage, comptes coupés et accès aux espaces (F-ADM-002, F-AUD-001). */
class ConnexionTest extends TestCase
{
    use RefreshDatabase;

    private function tenter(string $identifiant, string $motDePasse = 'password'): TestResponse
    {
        return $this->from(route('connexion'))->post(route('connexion.store'), ['identifiant' => $identifiant, 'password' => $motDePasse]);
    }

    /** @return list<EvenementConnexion> */
    private function evenements(): array
    {
        return JournalConnexion::query()->orderBy('id')->get()->map->evenement->all();
    }

    public function test_un_compte_sans_courriel_se_connecte_avec_son_identifiant(): void
    {
        $compte = User::factory()->create(['identifiant' => '2026-00042', 'email' => null]);

        $this->tenter('2026-00042')->assertRedirect(route('espaces'));

        $this->assertAuthenticatedAs($compte);
        $this->assertNotNull($compte->fresh()->derniere_connexion);
        $this->assertSame([EvenementConnexion::ConnexionReussie], $this->evenements());
    }

    public function test_le_refus_ne_dit_pas_si_l_identifiant_existe(): void
    {
        User::factory()->create(['identifiant' => 'marie']);
        $attendu = 'Identifiant ou mot de passe incorrect. Il vous reste 4 essais avant un blocage temporaire.';

        $this->tenter('marie', 'faux')->assertSessionHasErrors(['connexion' => $attendu]);
        $this->tenter('inconnu', 'faux')->assertSessionHasErrors(['connexion' => $attendu]);

        $this->assertGuest();
        $this->assertSame([EvenementConnexion::Echec, EvenementConnexion::Echec], $this->evenements());
    }

    public function test_cinq_echecs_bloquent_meme_le_bon_mot_de_passe_puis_le_blocage_se_leve(): void
    {
        User::factory()->create(['identifiant' => 'marie']);

        for ($essai = 1; $essai <= 5; $essai++) {
            $this->tenter('marie', 'faux');
        }

        $this->tenter('marie')->assertSessionHasErrors(['connexion' => 'Trop d’essais. Réessayez dans 5 minutes.']);
        $this->assertGuest();
        $this->assertSame(EvenementConnexion::CompteBloque, last($this->evenements()));

        $this->travel(301)->seconds();
        $this->tenter('marie');
        $this->assertAuthenticated();
    }

    #[DataProvider('statutsCoupes')]
    public function test_un_compte_coupe_ne_se_connecte_pas(StatutCompte $statut, string $titre): void
    {
        User::factory()->create(['identifiant' => 'yaovi', 'statut' => $statut]);

        $this->tenter('yaovi', 'faux')->assertSessionHasErrors('connexion');
        $this->tenter('yaovi')->assertRedirect(route('connexion.compte-desactive'));
        $this->get(route('connexion.compte-desactive'))->assertSee($titre);
        $this->assertGuest();
    }

    /** @return iterable<string, array{StatutCompte, string}> */
    public static function statutsCoupes(): iterable
    {
        yield 'désactivé' => [StatutCompte::Desactive, 'Compte désactivé'];
        yield 'suspendu' => [StatutCompte::Suspendu, 'Compte suspendu'];
    }

    public function test_la_deconnexion_ferme_la_session_et_se_note_au_journal(): void
    {
        $this->connecter('eleve');

        $this->post(route('deconnexion'))->assertRedirect(route('connexion'));

        $this->assertGuest();
        $this->assertSame([EvenementConnexion::Deconnexion], $this->evenements());
        $this->get(route('eleve.accueil'))->assertRedirect(route('connexion'));
    }

    #[DataProvider('espaces')]
    public function test_chaque_role_n_ouvre_que_son_espace(string $role, string $accueil): void
    {
        $this->connecter($role);

        $this->get(route('espaces'))->assertRedirect(route($accueil));

        foreach (array_unique(array_column(iterator_to_array(self::espaces()), 1)) as $page) {
            $reponse = $this->get(route($page));
            $page === $accueil ? $this->assertNotSame(403, $reponse->status()) : $reponse->assertForbidden();
        }
    }

    /** @return iterable<string, array{string, string}> */
    public static function espaces(): iterable
    {
        yield 'proviseur' => ['proviseur', 'administration.accueil'];
        yield 'délégué' => ['administrateur_delegue', 'administration.accueil'];
        yield 'enseignant' => ['enseignant', 'enseignant.classes.index'];
        yield 'parent' => ['parent', 'parent.enfants'];
        yield 'élève' => ['eleve', 'eleve.accueil'];
    }

    public function test_plusieurs_roles_donnent_le_choix_entre_leurs_espaces_seulement(): void
    {
        $this->connecter('proviseur', 'enseignant');

        $this->get(route('espaces'))
            ->assertOk()
            ->assertSee('Espace enseignant')
            ->assertSee('Gérer l’établissement')
            ->assertDontSee('Espace parent');
    }

    public function test_un_compte_sans_role_n_ouvre_rien(): void
    {
        $this->connecter();

        $this->get(route('espaces'))->assertForbidden();
    }

    public function test_un_profil_administratif_ouvre_l_administration_tant_qu_il_est_actif(): void
    {
        $profil = ProfilAdministratif::factory()->create(['nom' => 'Censeur']);
        $this->connecter()->assignRole($profil->role);

        $this->get(route('administration.delegue.accueil'))->assertOk()->assertSee('Censeur');

        $profil->update(['actif' => false]);
        $this->get(route('administration.delegue.accueil'))->assertForbidden();
    }

    public function test_une_page_demandee_avant_la_connexion_s_ouvre_apres(): void
    {
        User::factory()->create(['identifiant' => 'marie']);
        $this->get(route('administration.examens.index'))->assertRedirect(route('connexion'));

        $this->tenter('marie')->assertRedirect(route('administration.examens.index'));
    }
}
