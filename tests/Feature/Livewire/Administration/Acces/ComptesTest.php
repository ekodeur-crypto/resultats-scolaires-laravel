<?php

namespace Tests\Feature\Livewire\Administration\Acces;

use App\Enums\StatutCompte;
use App\Enums\TypePerimetre;
use App\Livewire\Administration\Acces\CreerUtilisateur;
use App\Livewire\Administration\Acces\FicheUtilisateur;
use App\Livewire\Administration\Acces\GestionAcces;
use App\Livewire\Administration\Acces\ModifierUtilisateur;
use App\Models\JournalAudit;
use App\Models\Perimetre;
use App\Models\User;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Gestion des comptes (F-ADM-002, RB-ADM-001, SEC-006, SEC-007). */
class ComptesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesEtPermissionsSeeder::class);
    }

    /** Administrateur délégué qui gère les comptes de tout l'établissement. */
    private function gestionnaire(string ...$permissions): User
    {
        $compte = $this->connecter('administrateur_delegue');
        $role = Role::findByName('administrateur_delegue')->givePermissionTo('utilisateurs.consulter', ...$permissions);
        Perimetre::factory()->create([
            'user_id' => $compte->id, 'delegation_id' => null, 'role_id' => $role->id, 'type' => TypePerimetre::Etablissement,
        ]);

        return $compte;
    }

    private function compte(string $role = 'enseignant', array $attributs = []): User
    {
        return User::factory()->create($attributs)->assignRole($role);
    }

    public function test_creer_un_compte_montre_une_fois_un_mot_de_passe_provisoire(): void
    {
        $auteur = $this->connecter('proviseur');
        $page = Livewire::test(CreerUtilisateur::class)
            ->set(['nom' => ' Afi T. ', 'identifiant' => 'Afi.T', 'profil' => 'enseignant'])
            ->call('creer')->assertHasNoErrors();

        $compte = User::firstWhere('identifiant', 'afi.t');
        $motDePasse = $page->get('cree')['motDePasse'];

        $page->assertSee($motDePasse);
        $this->assertSame('Afi T.', $compte->name);
        $this->assertNull($compte->email);
        $this->assertTrue($compte->hasRole('enseignant'));
        $this->assertTrue($compte->doit_changer_mot_de_passe);
        $this->assertTrue(Hash::check($motDePasse, $compte->password));

        $trace = JournalAudit::firstWhere('operation', 'utilisateurs.creer_enseignant');
        $this->assertSame($auteur->id, $trace->user_id);
        $this->assertStringNotContainsString($motDePasse, $trace->toJson());

        $page->call('autre')->assertSet('cree', null)->assertDontSee($motDePasse);
    }

    /** « Deux comptes ne peuvent pas être confondus » : les majuscules ne suffisent pas à les distinguer. */
    #[DataProvider('saisiesRefusees')]
    public function test_une_saisie_incorrecte_est_refusee(array $saisie, string $champ): void
    {
        $this->connecter('proviseur');
        User::factory()->create(['identifiant' => 'Komi', 'email' => 'Komi@example.test']);

        Livewire::test(CreerUtilisateur::class)
            ->set(['nom' => 'Afi T.', 'identifiant' => 'afi', 'profil' => 'enseignant', ...$saisie])
            ->call('creer')->assertHasErrors($champ);

        $this->assertDatabaseMissing('users', ['name' => 'Afi T.']);
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function saisiesRefusees(): iterable
    {
        yield 'nom absent' => [['nom' => ' '], 'nom'];
        yield 'identifiant déjà pris' => [['identifiant' => 'KOMI'], 'identifiant'];
        yield 'identifiant avec espace' => [['identifiant' => 'afi t'], 'identifiant'];
        yield 'courriel déjà pris' => [['courriel' => 'komi@EXAMPLE.test'], 'courriel'];
        yield 'profil inconnu' => [['profil' => 'proviseur'], 'profil'];
        yield 'téléphone' => [['telephone' => 'abc'], 'telephone'];
    }

    public function test_modifier_garde_l_ancienne_et_la_nouvelle_valeur(): void
    {
        $this->connecter('proviseur');
        $compte = $this->compte(attributs: ['name' => 'Komi', 'identifiant' => 'komi', 'email' => null]);

        Livewire::test(ModifierUtilisateur::class, ['utilisateur' => $compte->id])
            ->set('nom', 'Komi A.')->set('courriel', 'komi@example.test')
            ->call('enregistrer')->assertHasNoErrors()
            ->assertRedirect(route('administration.acces.utilisateurs.show', $compte));

        $trace = JournalAudit::firstWhere('operation', 'utilisateurs.modifier');
        $this->assertEquals(['name' => 'Komi', 'email' => null], $trace->ancienne_valeur);
        $this->assertEquals(['name' => 'Komi A.', 'email' => 'komi@example.test'], $trace->nouvelle_valeur);
    }

    public function test_desactiver_suspendre_et_reactiver_sont_historises(): void
    {
        $this->connecter('proviseur');
        $compte = $this->compte();
        $page = Livewire::test(FicheUtilisateur::class, ['utilisateur' => $compte->id]);

        foreach (['suspendre' => StatutCompte::Suspendu, 'activer' => StatutCompte::Actif, 'desactiver' => StatutCompte::Desactive] as $action => $statut) {
            $page->call('demander', $action)->set('motif', "Motif {$action}")->call('changerStatut')->assertHasNoErrors();
            $this->assertSame($statut, $compte->fresh()->statut);
            $this->assertDatabaseHas('journaux_audit', ['operation' => "utilisateurs.{$action}", 'motif' => "Motif {$action}"]);
        }
    }

    public function test_personne_ne_change_son_propre_statut_ni_ne_se_reinitialise(): void
    {
        $compte = $this->connecter('proviseur');

        foreach (['desactiver', 'suspendre', 'reinitialiser'] as $action) {
            Livewire::test(FicheUtilisateur::class, ['utilisateur' => $compte->id])->call('demander', $action)->assertForbidden();
        }
    }

    public function test_le_dernier_proviseur_actif_reste_actif(): void
    {
        $proviseur = $this->compte('proviseur');
        $this->gestionnaire('utilisateurs.desactiver', 'utilisateurs.creer_administrateur');

        Livewire::test(FicheUtilisateur::class, ['utilisateur' => $proviseur->id])
            ->call('demander', 'desactiver')
            ->call('changerStatut')
            ->assertHasErrors('general')
            ->assertDispatched('toast', function (string $event, array $params): bool {
                return $params['etat'] === 'danger'
                    && $params['message'] === 'C’est le seul compte proviseur actif : il doit le rester.';
            });

        $this->assertTrue($proviseur->fresh()->estActif());
    }

    /** Sans cette règle, réinitialiser l'accès du proviseur suffirait pour prendre sa place. */
    public function test_un_delegue_n_agit_pas_sur_un_compte_d_administration(): void
    {
        $this->gestionnaire('utilisateurs.modifier', 'utilisateurs.desactiver', 'utilisateurs.reinitialiser_acces');

        foreach (['proviseur', 'administrateur_delegue'] as $role) {
            $cible = $this->compte($role);
            Livewire::test(FicheUtilisateur::class, ['utilisateur' => $cible->id])->assertDontSee('Réinitialiser l’accès')
                ->call('demander', 'reinitialiser')->assertForbidden();
            Livewire::test(FicheUtilisateur::class, ['utilisateur' => $cible->id])->call('demander', 'desactiver')->assertForbidden();
            Livewire::test(ModifierUtilisateur::class, ['utilisateur' => $cible->id])->assertForbidden();
        }

        Livewire::test(FicheUtilisateur::class, ['utilisateur' => $this->compte()->id])
            ->call('demander', 'reinitialiser')->call('reinitialiser')->assertOk();
    }

    /** SEC-003 : sans périmètre, ni liste ni fiche, même avec l'identifiant dans l'adresse. */
    public function test_un_delegue_sans_perimetre_ne_voit_aucun_compte(): void
    {
        $cible = $this->compte(attributs: ['name' => 'Komi Attiogbe']);
        $this->connecter('administrateur_delegue');
        Role::findByName('administrateur_delegue')->givePermissionTo('utilisateurs.consulter');

        Livewire::test(GestionAcces::class)->assertDontSee('Komi Attiogbe');
        $this->get(route('administration.acces.utilisateurs.show', $cible))->assertForbidden();
    }

    public function test_reinitialiser_remplace_le_mot_de_passe_sans_le_journaliser(): void
    {
        $this->connecter('proviseur');
        $compte = $this->compte();

        $page = Livewire::test(FicheUtilisateur::class, ['utilisateur' => $compte->id])
            ->call('demander', 'reinitialiser')->call('reinitialiser');
        $motDePasse = $page->get('motDePasse');

        $page->assertSee($motDePasse);
        $this->assertTrue(Hash::check($motDePasse, $compte->fresh()->password));
        $this->assertTrue($compte->fresh()->doit_changer_mot_de_passe);
        $this->assertStringNotContainsString($motDePasse, JournalAudit::all()->toJson());
    }

    public function test_la_liste_se_filtre_et_se_pagine(): void
    {
        $this->connecter('proviseur');
        $this->compte('parent', ['name' => 'Agbeko Mensah']);
        $this->compte(attributs: ['name' => 'Yaovi S.', 'statut' => StatutCompte::Suspendu]);
        User::factory()->count(25)->sequence(fn ($s) => ['name' => sprintf('Aa %02d', $s->index)])->create();

        Livewire::test(GestionAcces::class)
            ->assertSee('Page 1 sur 2')->assertDontSee('Yaovi S.')
            ->call('nextPage')->assertSee('Yaovi S.')
            ->set('recherche', 'agbeko')->assertSee('Agbeko Mensah')->assertDontSee('Yaovi S.')
            ->set('recherche', '')->set('profil', 'parent')->assertSee('Agbeko Mensah')->assertDontSee('Yaovi S.')
            ->set('profil', 'tous')->set('etat', 'suspendu')->assertSee('Yaovi S.')->assertDontSee('Agbeko Mensah')
            ->set('recherche', '%')->assertSee('Aucun utilisateur');
    }
}
