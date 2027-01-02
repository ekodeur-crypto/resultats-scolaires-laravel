<?php

namespace Tests\Feature\Autorisations;

use App\Enums\TypePerimetre;
use App\Http\Middleware\AccesPage;
use App\Livewire\Administration\Acces\CreerUtilisateur;
use App\Livewire\Administration\Acces\GestionAcces;
use App\Livewire\Administration\Acces\PermissionsProfil;
use App\Livewire\Administration\Annees\CreerAnnee;
use App\Livewire\Administration\Annees\ListeAnnees;
use App\Livewire\Administration\Archives\GestionArchives;
use App\Livewire\Administration\Configuration\EditerBulletin;
use App\Livewire\Administration\Configuration\GestionConfiguration;
use App\Livewire\Administration\Deliberations\DeliberationClasse;
use App\Livewire\Administration\Eleves\AssocierEnfants;
use App\Livewire\Administration\Eleves\ChangerClasse;
use App\Livewire\Administration\Eleves\CreerEleve;
use App\Livewire\Administration\Eleves\GestionEleves;
use App\Livewire\Administration\Enseignants\GestionEnseignants;
use App\Livewire\Administration\Examens\CreerExamen;
use App\Livewire\Administration\Notes\CorrigerNote;
use App\Livewire\Administration\Publication\DemanderCorrection;
use App\Livewire\Administration\Publication\HistoriquePublications;
use App\Livewire\Administration\Publication\PreparerPublication;
use App\Livewire\Enseignant\Appreciations\SaisirAppreciations;
use App\Livewire\Enseignant\Notes\SaisirNotes;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\EpreuveClasse;
use App\Models\ParentEleve;
use App\Models\Perimetre;
use App\Models\ProfilAdministratif;
use App\Support\Autorisation\MatricePermissions;
use App\Support\Autorisation\PermissionsPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Chaque page et chaque action demandent leur permission, côté serveur (SEC-001, SEC-002, SEC-004). */
class PagesEtActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_chaque_page_des_espaces_a_sa_permission_et_aucune_n_est_inconnue(): void
    {
        $routes = collect(Route::getRoutes()->getRoutesByName())->keys()
            ->filter(fn (string $nom): bool => preg_match('/^(administration|enseignant|eleve|parent)\./', $nom) === 1);

        $this->assertEqualsCanonicalizing($routes->values()->all(), array_keys(PermissionsPages::toutes()));

        foreach (PermissionsPages::toutes() as $page => $permissions) {
            foreach ($permissions as $permission) {
                $this->assertTrue(MatricePermissions::existe($permission), "{$page} : {$permission}");
            }
        }
    }

    public function test_une_page_absente_de_la_liste_est_refusee(): void
    {
        Route::middleware(['web', 'auth', AccesPage::class])->get('/essai', fn () => 'ouvert')->name('administration.essai');
        $this->connecter('proviseur');

        $this->get('/essai')->assertForbidden();
    }

    /** Droits d'office de l'administrateur délégué (MP-001 § 3). */
    #[DataProvider('pagesDuDelegue')]
    public function test_le_delegue_n_ouvre_que_les_pages_permises(string $page, array $parametres, bool $ouverte): void
    {
        $this->connecter('administrateur_delegue');

        $this->get(route($page, $parametres))->assertStatus($ouverte ? 200 : 403);
    }

    /** @return iterable<string, array{string, array<int, string>, bool}> */
    public static function pagesDuDelegue(): iterable
    {
        foreach (['delegue.accueil', 'eleves.index', 'eleves.create', 'notes.index', 'examens.index', 'annees.index', 'configuration.index', 'organisation.index', 'enseignants.index', 'documents.index', 'publication.historique'] as $page) {
            yield $page => ["administration.{$page}", [], true];
        }

        foreach (['statistiques', 'acces.index', 'acces.create', 'archives.index', 'deliberations.index', 'publication.index', 'publication.correction', 'notes.correction', 'annees.create', 'annees.promotions', 'examens.create'] as $page) {
            yield $page => ["administration.{$page}", [], false];
        }

        yield 'eleves.classe' => ['administration.eleves.classe', [1], false];
        yield 'profils.permissions' => ['administration.acces.profils.permissions', [1], false];
    }

    public function test_valider_les_notes_est_refuse_sans_la_permission(): void
    {
        $feuille = EpreuveClasse::factory()->create();
        $delegue = $this->connecter('administrateur_delegue');
        Perimetre::factory()->create([
            'user_id' => $delegue->id,
            'delegation_id' => null,
            'role_id' => Role::findByName('administrateur_delegue')->id,
            'type' => TypePerimetre::Classe,
            'classe_annuelle_id' => $feuille->classe_annuelle_id,
        ]);

        $this->post(route('administration.notes.valider', $feuille))->assertForbidden();
        $this->get(route('administration.notes.show', $feuille))->assertOk()->assertDontSee('Valider les notes');
    }

    public function test_le_menu_ne_montre_que_les_pages_ouvertes(): void
    {
        $this->connecter('administrateur_delegue');

        $this->get(route('administration.accueil'))->assertRedirect(route('administration.delegue.accueil'));
        $this->get(route('administration.delegue.accueil'))
            ->assertSee(route('administration.eleves.index'))
            ->assertDontSee(route('administration.acces.index'))
            ->assertDontSee(route('administration.archives.index'))
            ->assertDontSee(route('administration.statistiques'));
    }

    /** Le compte peut avoir la page ouverte : l'action refait son propre contrôle. */
    #[DataProvider('actions')]
    public function test_une_action_est_refusee_sans_sa_permission(string $composant, array $parametres, string $action, array $arguments = [], array $etat = []): void
    {
        $this->connecter('proviseur');
        if (($parametres['classe'] ?? null) === 'FEUILLE') {
            $parametres['classe'] = (string) EpreuveClasse::factory()->create()->id;
        }

        if (($parametres['classe'] ?? null) === 'CLASSE') {
            $parametres['classe'] = (string) ClasseAnnuelle::factory()->create()->id;
        }

        if (($parametres['parent'] ?? null) === 'PARENT') {
            $parametres['parent'] = (string) ParentEleve::factory()->create()->id;
        }

        if (($parametres['eleve'] ?? null) === 'ELEVE') {
            $parametres['eleve'] = (string) Eleve::factory()->create()->id;
        }

        if (($parametres['profil'] ?? null) === 'PROFIL') {
            $parametres['profil'] = (string) ProfilAdministratif::factory()->create()->id;
        }

        $page = Livewire::test($composant, $parametres)->set($etat);
        $this->connecter('administrateur_delegue');
        Role::findByName('administrateur_delegue')->revokePermissionTo('eleves.creer');

        $page->call($action, ...$arguments)->assertForbidden();
    }

    /** @return iterable<string, array<int, mixed>> */
    public static function actions(): iterable
    {
        yield 'créer un administrateur (AUT-009)' => [CreerUtilisateur::class, [], 'creer', [], ['profil' => 'administrateur_delegue']];
        yield 'créer un enseignant' => [CreerUtilisateur::class, [], 'creer', [], ['profil' => 'enseignant']];
        yield 'modifier des permissions (AUT-011)' => [PermissionsProfil::class, ['profil' => 'PROFIL'], 'enregistrer'];
        yield 'créer une année' => [CreerAnnee::class, [], 'creer'];
        yield 'activer une année' => [ListeAnnees::class, [], 'activer'];
        yield 'restaurer (AUT-014)' => [GestionArchives::class, [], 'restaurer'];
        yield 'ouvrir une restauration' => [GestionArchives::class, [], 'ouvrirRestauration', ['x']];
        yield 'créer une sauvegarde' => [GestionArchives::class, [], 'creerSauvegarde'];
        yield 'identité' => [GestionConfiguration::class, [], 'enregistrerEtablissement'];
        yield 'calcul' => [GestionConfiguration::class, [], 'enregistrerCalcul'];
        yield 'bulletin' => [EditerBulletin::class, [], 'enregistrer'];
        yield 'reprendre un bulletin' => [EditerBulletin::class, [], 'reprendre', [1]];
        yield 'aperçu du bulletin' => [EditerBulletin::class, [], 'telechargerApercu'];
        yield 'notifications' => [GestionConfiguration::class, [], 'enregistrerNotifications'];
        yield 'valider les décisions' => [DeliberationClasse::class, ['classe' => 'CLASSE'], 'validerLesDecisions'];
        yield 'choisir un enfant' => [AssocierEnfants::class, ['parent' => 'PARENT'], 'choisir', ['x']];
        yield 'retirer un enfant' => [AssocierEnfants::class, ['parent' => 'PARENT'], 'retirer', ['x']];
        yield 'associer un enfant' => [AssocierEnfants::class, ['parent' => 'PARENT'], 'enregistrer'];
        yield 'changer de classe' => [ChangerClasse::class, ['eleve' => 'ELEVE'], 'confirmer'];
        yield 'créer un élève' => [CreerEleve::class, [], 'enregistrer'];
        yield 'remplacer' => [GestionEnseignants::class, [], 'enregistrerRemplacement'];
        yield 'brouillon d’examen' => [CreerExamen::class, [], 'enregistrerBrouillon'];
        yield 'corriger une note' => [CorrigerNote::class, [], 'enregistrer'];
        yield 'demander une correction' => [DemanderCorrection::class, [], 'envoyer'];
        yield 'ouvrir une suspension' => [HistoriquePublications::class, [], 'ouvrirSuspension', ['x']];
        yield 'suspendre' => [HistoriquePublications::class, [], 'suspendre'];
        yield 'reprendre' => [HistoriquePublications::class, [], 'reprendre', ['x']];
        yield 'préparer une publication' => [PreparerPublication::class, [], 'ouvrirConfirmation'];
        yield 'publier' => [PreparerPublication::class, [], 'publier'];
        yield 'soumettre les notes' => [SaisirNotes::class, ['classe' => 'FEUILLE'], 'soumettre'];
        yield 'confirmer les notes' => [SaisirNotes::class, ['classe' => 'FEUILLE'], 'ouvrirConfirmation'];
        yield 'appréciations' => [SaisirAppreciations::class, [], 'enregistrer'];
    }

    /** SEC-004 : publier et programmer sont deux droits. */
    public function test_publier_ne_permet_pas_de_programmer(): void
    {
        $this->connecter('administrateur_delegue');
        Role::findByName('administrateur_delegue')->givePermissionTo('publications.preparer', 'publications.publier');

        Livewire::test(PreparerPublication::class)->call('publier')->assertOk();
        Livewire::test(PreparerPublication::class)->set('quand', 'programmer')->call('publier')->assertForbidden();
    }

    /** La propriété publique d'un onglet peut être changée depuis le navigateur. */
    public function test_un_onglet_interdit_ne_s_ouvre_pas(): void
    {
        $this->connecter('administrateur_delegue');
        Livewire::test(GestionEnseignants::class)
            ->assertDontSee('Affectations')
            ->set('onglet', 'affectations')
            ->assertSet('onglet', 'enseignants');

        $this->connecter('administrateur_delegue');
        Role::findByName('administrateur_delegue')->revokePermissionTo('eleves.consulter');
        Livewire::test(GestionEleves::class)->assertSet('onglet', 'parents');
        Livewire::test(GestionAcces::class)->assertForbidden();
    }

    public function test_un_delegue_ne_cree_que_les_comptes_permis(): void
    {
        $this->connecter('administrateur_delegue');
        Role::findByName('administrateur_delegue')->givePermissionTo('utilisateurs.creer_enseignant');

        Livewire::test(CreerUtilisateur::class)
            ->assertSet('profil', 'enseignant')
            ->assertDontSee('Administrateur délégué')
            ->set(['nom' => 'Afi T.', 'identifiant' => 'afi.t'])
            ->call('creer')->assertHasNoErrors();

        // AUT-009 : le profil est une propriété publique, modifiable depuis le navigateur.
        Livewire::test(CreerUtilisateur::class)
            ->set(['nom' => 'Esso T.', 'identifiant' => 'esso.t', 'profil' => 'administrateur_delegue'])
            ->call('creer')->assertForbidden();
        $this->assertDatabaseMissing('users', ['identifiant' => 'esso.t']);
    }
}
