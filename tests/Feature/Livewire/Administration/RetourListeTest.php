<?php

namespace Tests\Feature\Livewire\Administration;

use App\Enums\StatutCompte;
use App\Livewire\Administration\Acces\FicheUtilisateur;
use App\Livewire\Administration\Acces\GestionAcces;
use App\Livewire\Administration\Eleves\DossierEleve;
use App\Livewire\Administration\Eleves\GestionEleves;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Delegation;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** F-ADM-002 à 004, F-ELE-001, F-PAR-001 : retour depuis une fiche et abandon des brouillons. */
class RetourListeTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_retour_utilisateurs_retablit_la_page_et_cible_le_voisin_si_le_statut_a_change(): void
    {
        $this->connecter('proviseur');
        $comptes = User::factory()->count(23)->sequence(fn ($s) => ['name' => sprintf('Mensah %02d', $s->index)])
            ->create()->each(fn (User $compte) => $compte->assignRole('parent'));

        $liste = Livewire::test(GestionAcces::class)
            ->set(['recherche' => 'Mensah', 'profil' => 'parent', 'etat' => 'actif'])
            ->call('nextPage')->assertSee('Page 2 sur 2');
        $retour = $this->reference($liste->html(), 1);

        Livewire::withQueryParams(['retour' => $retour])->test(FicheUtilisateur::class, ['utilisateur' => $comptes[21]->id])
            ->call('demander', 'suspendre')->call('changerStatut')->assertHasNoErrors()
            ->assertSeeHtml('href="'.route('administration.acces.index', ['retour' => $retour]).'"');
        $this->assertSame(StatutCompte::Suspendu, $comptes[21]->fresh()->statut);

        Livewire::withQueryParams(['retour' => $retour])->test(GestionAcces::class)
            ->assertSet('recherche', 'Mensah')->assertSet('profil', 'parent')->assertSet('etat', 'actif')
            ->assertSee('Page 2 sur 2')->assertDontSee('Mensah 21')
            ->assertSeeHtml('data-focus-retour="utilisateur-'.$comptes[22]->id.'"');
    }

    public function test_le_retour_eleves_retablit_la_classe_la_page_et_le_focus_sans_les_imposer_aux_visites_directes(): void
    {
        $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->courante()->create();
        $classe = ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $annee->id]);
        $eleves = Eleve::factory()->count(21)->sequence(fn ($s) => ['nom' => sprintf('Koffi %02d', $s->index)])
            ->has(Inscription::factory()->validee()->state(['classe_annuelle_id' => $classe->id]))->create();
        $cible = $eleves->last();

        $liste = Livewire::test(GestionEleves::class)
            ->set(['recherche' => 'Koffi', 'classe' => (string) $classe->id, 'etat' => 'validee'])
            ->assertSee('21 élèves')->assertDontSee('Koffi 20')
            ->call('nextPage')->assertSee('Page 2 sur 2')->assertSee('Koffi 20')->assertDontSee('Koffi 00');
        $retour = $this->reference($liste->html(), 0);
        Livewire::withQueryParams(['retour' => $retour])->test(DossierEleve::class, ['eleve' => (string) $cible->id])
            ->assertSeeHtml('href="'.route('administration.eleves.index', ['retour' => $retour]).'"');

        Livewire::withQueryParams([])->test(GestionEleves::class)->assertSet('recherche', '')->assertSee('Page 1 sur 2');
        Livewire::withQueryParams(['retour' => $retour])->test(GestionEleves::class)
            ->assertSet('recherche', 'Koffi')->assertSet('classe', (string) $classe->id)->assertSet('etat', 'validee')
            ->assertSee('Page 2 sur 2')->assertSeeHtml('data-focus-retour="eleve-'.$cible->id.'"')
            ->set('recherche', 'Koffi 00')->assertSee('Koffi 00')->assertDontSeeHtml('data-focus-retour=');

        $cible->update(['nom' => 'Autre']);
        Livewire::withQueryParams(['retour' => $retour])->test(GestionEleves::class)
            ->assertSet('paginators.page', 1)->assertSeeHtml('data-focus-retour="eleve-'.$eleves[19]->id.'"');
    }

    public function test_la_recherche_est_privee_et_un_retour_inconnu_est_ignore(): void
    {
        $this->connecter('proviseur');
        User::factory()->create(['name' => 'Mensah']);
        $liste = Livewire::test(GestionAcces::class)->set('recherche', 'Mensah');
        $retour = $this->reference($liste->html(), 0);

        Livewire::withQueryParams(['retour' => $retour])->test(GestionEleves::class)->assertSet('recherche', '');
        $this->connecter('proviseur');
        Livewire::withQueryParams(['retour' => $retour])->test(GestionAcces::class)->assertSet('recherche', '');
        Livewire::withQueryParams(['retour' => 'inconnu'])->test(GestionAcces::class)->assertSet('recherche', '');
    }

    public function test_chaque_filtre_eleve_repart_de_la_premiere_page(): void
    {
        $this->connecter('proviseur');
        AnneeScolaire::factory()->courante()->create();
        Eleve::factory()->count(50)->create(['nom' => 'Koffi']);

        Livewire::test(GestionEleves::class)->assertSee('Page 1 sur 3')
            ->call('nextPage')->set('recherche', 'Koffi')->assertSee('Page 1 sur 3')
            ->call('nextPage')->set('etat', 'validee')->assertSet('paginators.page', 1)->assertSee('Aucun élève trouvé')
            ->set('etat', 'tous')->call('nextPage')->set('classe', '1')->assertSet('paginators.page', 1);
    }

    public function test_la_recherche_ne_rend_que_vingt_lignes_meme_avec_deux_mille_eleves(): void
    {
        $this->connecter('proviseur');
        AnneeScolaire::factory()->courante()->create();

        $effectif = 0;
        foreach ([50, 500, 2000] as $total) {
            Eleve::factory()->count($total - $effectif)->insert(['nom' => 'Mensah']);
            $effectif = $total;
            $liste = Livewire::test(GestionEleves::class)->set('recherche', 'Mensah')->assertSee($total.' élèves');
            $this->assertSame(20, substr_count($liste->html(), 'data-retour="'));
        }
    }

    public function test_annuler_le_parent_efface_le_brouillon_et_le_refus_sans_effacer_la_recherche(): void
    {
        $this->connecter('proviseur');
        Livewire::test(GestionEleves::class)->set('onglet', 'parents')->set('rechercheParent', 'Koffi')
            ->set('formulaireParent', true)->assertSeeHtml('wire:click="annulerParent"')
            ->set('nouveauParent.nom', 'Mensah')->set('nouveauParent.telephone', 'abc')
            ->call('creerParent')->assertHasErrors('general')
            ->call('annulerParent')->assertHasNoErrors()->assertSet('formulaireParent', false)
            ->assertSet('nouveauParent', ['nom' => '', 'prenoms' => '', 'telephone' => ''])
            ->assertSet('rechercheParent', 'Koffi');
    }

    public function test_annuler_les_panneaux_acces_efface_les_saisies_et_les_erreurs(): void
    {
        $this->connecter('proviseur');
        $delegation = Delegation::factory()->create();

        Livewire::test(GestionAcces::class)->set('onglet', 'profils')
            ->call('ouvrirProfil')->assertSeeHtml('wire:click="annulerProfil"')
            ->set('nomProfil', 'Profil')->set('descriptionProfil', 'Essai')
            ->call('creerProfil')->assertHasErrors('permissionProfil')
            ->call('annulerProfil')->assertHasNoErrors()->assertSet('formulaireProfil', false)
            ->assertSet('nomProfil', '')->assertSet('descriptionProfil', '')->assertSet('permissionProfil', '')
            ->set('onglet', 'delegations')->call('ouvrirDelegation')->assertSeeHtml('wire:click="annulerDelegation"')
            ->set(['delegataire' => '1', 'classeDelegation' => '2', 'motifDelegation' => 'Essai', 'finDelegation' => '2030-01-01'])
            ->call('creerDelegation')->assertHasErrors('permissionDelegation')
            ->call('annulerDelegation')->assertHasNoErrors()->assertSet('formulaireDelegation', false)
            ->assertSet('delegataire', '')->assertSet('classeDelegation', '')->assertSet('motifDelegation', '')->assertSet('finDelegation', '')
            ->call('ouvrirRevocation', $delegation->id)->assertSeeHtml('wire:click="annulerRevocation"')->set('motifRevocation', 'a')
            ->call('revoquer')->assertHasErrors('motifRevocation')
            ->call('annulerRevocation')->assertHasNoErrors()->assertSet('delegationARevoquer', null)->assertSet('motifRevocation', '');
    }

    private function reference(string $html, int $position): string
    {
        preg_match_all('/data-retour="([^"]+)"/', $html, $references);
        $this->assertArrayHasKey($position, $references[1]);
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9]{20}-\d+$/', $references[1][$position]);

        return $references[1][$position];
    }
}
