<?php

namespace Tests\Feature\Interface;

use App\Livewire\Administration\Acces\GestionAcces;
use App\Livewire\Administration\Annees\ListeAnnees;
use App\Livewire\Administration\Archives\GestionArchives;
use App\Livewire\Administration\Eleves\DossierEleve;
use App\Livewire\Administration\Eleves\GestionEleves;
use App\Livewire\Administration\Enseignants\GestionEnseignants;
use App\Livewire\Administration\Notes\GestionRattrapages;
use App\Livewire\Administration\Organisation\GestionOrganisation;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\Niveau;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Formulaires et détails des listes : panneau par-dessus, sans défiler la page. */
class PanneauxTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_dates_des_periodes_s_ouvrent_dans_un_panneau(): void
    {
        $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->create(['intitule' => '2026-2027']);

        Livewire::test(ListeAnnees::class)
            ->call('ouvrirPeriodes', $annee->id)
            ->assertSee('data-panneau', false)
            ->assertSee('Dates des périodes · 2026-2027')
            ->assertSee('Enregistrer les dates');
    }

    public function test_le_nouvel_enseignant_s_ouvre_dans_un_panneau(): void
    {
        $this->connecter('proviseur');

        Livewire::test(GestionEnseignants::class)
            ->set('formulaire', true)
            ->assertSee('data-panneau', false)
            ->assertSee('data-toasts-panneau', false)
            ->assertSee('Abandonner la saisie')
            ->assertSee('Nouvel enseignant');
    }

    public function test_annuler_efface_le_brouillon_enseignant_et_ses_erreurs(): void
    {
        $this->connecter('proviseur');

        Livewire::test(GestionEnseignants::class)
            ->set('formulaire', true)
            ->set('saisie.nom', 'Brouillon')
            ->call('creer')
            ->assertHasErrors('saisie.prenoms')
            ->call('annuler')
            ->assertSet('formulaire', false)
            ->set('formulaire', true)
            ->assertSet('saisie.nom', '')
            ->assertHasNoErrors();
    }

    public function test_la_nouvelle_classe_s_ouvre_dans_un_panneau(): void
    {
        $this->connecter('proviseur');
        AnneeScolaire::factory()->courante()->create();

        Livewire::test(GestionOrganisation::class)
            ->call('ouvrir')
            ->assertSee('data-panneau', false)
            ->assertSee('Nouvelle classe')
            ->assertDontSeeHtml('id="classe-niveau"')
            ->assertDontSeeHtml('wire:click="creerClasse"')
            ->assertSee('Créer un niveau')
            ->call('preparerNiveau')
            ->set('saisie.cycle', 'Collège')
            ->set('saisie.libelle', 'Sixième')
            ->set('saisie.ordre', '1')
            ->call('creerNiveau')
            ->assertHasNoErrors()
            ->assertSet('saisie.niveau', (string) Niveau::sole()->id)
            ->assertSeeHtml('id="classe-niveau"')
            ->assertSeeHtml('wire:click="creerClasse"');
    }

    public function test_une_classe_peut_etre_saisie_si_un_niveau_est_actif(): void
    {
        $this->connecter('proviseur');
        AnneeScolaire::factory()->courante()->create();
        Niveau::factory()->create(['actif' => true]);

        Livewire::test(GestionOrganisation::class)
            ->call('ouvrir')
            ->assertSeeHtml('id="classe-niveau"')
            ->assertDontSee('Créer un niveau');
    }

    /** F-CFG-002, SEC-002 : le droit de créer une classe ne suffit pas pour créer son niveau. */
    public function test_sans_droit_de_creer_un_niveau_le_panneau_oriente_vers_l_administration(): void
    {
        $this->connecter('proviseur');
        Role::findByName('proviseur')->revokePermissionTo('configuration.configurer_niveaux');
        AnneeScolaire::factory()->courante()->create();
        Niveau::factory()->create(['actif' => false]);

        Livewire::test(GestionOrganisation::class)
            ->call('ouvrir')
            ->assertSee('Demandez à l’administration')
            ->assertDontSeeHtml('wire:click="preparerNiveau"')
            ->assertDontSeeHtml('id="classe-niveau"')
            ->call('preparerNiveau')
            ->assertForbidden();
    }

    public function test_modifier_une_classe_ouvre_le_panneau(): void
    {
        $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->courante()->create();
        $classe = ClasseAnnuelle::factory()->create([
            'annee_scolaire_id' => $annee->id,
            'libelle' => '6e A',
        ]);

        Livewire::test(GestionOrganisation::class)
            ->call('ouvrirClasse', $classe->id)
            ->assertSee('data-panneau', false)
            ->assertSee('Modifier 6e A')
            ->assertSee('wire:click="ouvrirClasse('.$classe->id.')"', false);
    }

    public function test_le_nouveau_profil_s_ouvre_dans_un_panneau(): void
    {
        $this->connecter('proviseur');

        Livewire::test(GestionAcces::class)
            ->set('onglet', 'profils')
            ->call('ouvrirProfil')
            ->assertSee('data-panneau', false)
            ->assertSee('Nouveau profil');
    }

    public function test_le_nouveau_parent_s_ouvre_dans_un_panneau(): void
    {
        $this->connecter('proviseur');

        Livewire::test(GestionEleves::class)
            ->set('onglet', 'parents')
            ->set('formulaireParent', true)
            ->assertSee('data-panneau', false)
            ->assertSee('Nouveau parent');
    }

    public function test_le_rattrapage_s_ouvre_dans_un_panneau(): void
    {
        $this->connecter('proviseur');
        AnneeScolaire::factory()->courante()->create();

        Livewire::test(GestionRattrapages::class)
            ->call('ouvrir')
            ->assertSee('data-panneau', false)
            ->assertSee('Planifier un rattrapage');
    }

    public function test_modifier_le_dossier_eleve_ouvre_un_panneau(): void
    {
        $this->connecter('proviseur');
        AnneeScolaire::factory()->courante()->create();
        $eleve = Eleve::factory()->create(['nom' => 'Koffi', 'prenoms' => 'Ama']);

        Livewire::test(DossierEleve::class, ['eleve' => (string) $eleve->id])
            ->call('ouvrirEdition')
            ->assertSee('data-panneau', false)
            ->assertSee('Modifier le dossier');
    }

    public function test_le_parcours_d_archives_s_ouvre_dans_un_panneau(): void
    {
        $this->connecter('proviseur');
        $eleve = Eleve::factory()->create(['nom' => 'Koffi', 'prenoms' => 'Ama']);

        Livewire::test(GestionArchives::class)
            ->call('choisirEleve', $eleve->id)
            ->assertSee('data-panneau', false)
            ->assertSee('Parcours · Ama Koffi');
    }

    public function test_le_nom_d_un_eleve_ouvre_son_dossier(): void
    {
        $this->connecter('proviseur');
        AnneeScolaire::factory()->courante()->create();
        $eleve = Eleve::factory()->create(['nom' => 'Koffi', 'prenoms' => 'Ama']);

        Livewire::test(GestionEleves::class)
            ->assertSee('href="'.route('administration.eleves.show', $eleve->id).'"', false)
            ->assertSee('Koffi Ama');
    }
}
