<?php

namespace Tests\Feature\Interface;

use App\Enums\EtatSaisie;
use App\Enums\StatutAnnee;
use App\Enums\StatutExamen;
use App\Livewire\Administration\Annees\ListeAnnees;
use App\Livewire\Administration\Notes\DetailNotes;
use App\Models\AnneeScolaire;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\User;
use App\Support\Interface\Messages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/** Refus d'opération : message lisible, toast avec action, lignes de tableau ouvrables. */
class ToastsErreursTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_des_annees_porte_le_conteneur_des_toasts(): void
    {
        $this->connecter('proviseur');

        $this->get(route('administration.annees.index'))
            ->assertOk()
            ->assertSee('data-toasts', false);
    }

    public function test_activer_sans_periodes_refuse_sans_nom_de_champ_et_propose_les_dates(): void
    {
        $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->create(['intitule' => '2026-2027']);

        $page = Livewire::test(ListeAnnees::class)
            ->call('ouvrirActivation', $annee->id)
            ->call('activer')
            ->assertHasErrors('general')
            ->assertDontSee('periodes :')
            ->assertDispatched('toast', function (string $event, array $params) use ($annee): bool {
                return $params['etat'] === 'danger'
                    && $params['message'] === 'Indiquez d’abord les dates des trimestres ou des semestres.'
                    && $params['action']['libelle'] === 'Indiquer les dates'
                    && $params['action']['url'] === route('administration.annees.index', ['periodes' => $annee->id]);
            });

        $this->assertSame('Indiquez d’abord les dates des trimestres ou des semestres.', $page->errors()->first('general'));

        $this->assertFalse($annee->fresh()->est_courante);
    }

    public function test_apres_un_refus_on_peut_encore_ouvrir_l_activation(): void
    {
        $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->create();

        Livewire::test(ListeAnnees::class)
            ->call('ouvrirActivation', $annee->id)
            ->call('activer')
            ->assertHasErrors('general')
            ->call('ouvrirActivation', $annee->id)
            ->assertSet('aActiver', $annee->id)
            ->assertSee('Activer cette année ?');
    }

    public function test_les_dates_des_trimestres_s_enregistrent_depuis_la_liste_des_annees(): void
    {
        $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->create([
            'intitule' => '2026-2027',
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-15',
        ]);

        Livewire::test(ListeAnnees::class)
            ->call('ouvrirPeriodes', $annee->id)
            ->set('datesPeriodes', [
                ['date_debut' => '2026-09-01', 'date_fin' => '2026-12-18'],
                ['date_debut' => '2027-01-04', 'date_fin' => '2027-03-26'],
                ['date_debut' => '2027-04-12', 'date_fin' => '2027-07-15'],
            ])
            ->call('enregistrerPeriodes')
            ->assertHasNoErrors()
            ->assertDispatched('toast', function (string $event, array $params): bool {
                return $params['etat'] === 'succes' && $params['message'] === 'Trimestres enregistrés.';
            });

        $this->assertSame(3, Periode::query()->where('annee_scolaire_id', $annee->id)->count());
    }

    public function test_le_nom_d_un_examen_ouvre_sa_fiche(): void
    {
        $this->connecter('proviseur');
        $periode = Periode::factory()->create();
        $periode->anneeScolaire->update(['est_courante' => true, 'statut' => StatutAnnee::Active]);
        $examen = Examen::factory()->create([
            'periode_id' => $periode->id,
            'annee_scolaire_id' => $periode->annee_scolaire_id,
            'intitule' => 'Composition du 1er trimestre',
        ]);

        $this->get(route('administration.examens.index'))
            ->assertOk()
            ->assertSee('href="'.route('administration.examens.show', $examen->id).'"', false)
            ->assertSee('Composition du 1er trimestre');
    }

    public function test_le_nom_d_un_parent_ouvre_ses_enfants(): void
    {
        $this->connecter('proviseur');
        $parent = ParentEleve::factory()->create(['nom' => 'Mensah', 'prenoms' => 'Afi']);

        $this->get(route('administration.eleves.index', ['onglet' => 'parents']))
            ->assertOk()
            ->assertSee('href="'.route('administration.eleves.parents.enfants', $parent->id).'"', false);
    }

    public function test_le_nom_d_un_compte_ouvre_sa_fiche(): void
    {
        $this->connecter('proviseur');
        $compte = User::factory()->create(['name' => 'Esso T.']);

        $this->get(route('administration.acces.index'))
            ->assertOk()
            ->assertSee('href="'.route('administration.acces.utilisateurs.show', $compte).'"', false);
    }

    public function test_valider_sans_configuration_d_examen_refuse_en_toast_avec_le_bouton(): void
    {
        $this->connecter('proviseur');
        $feuille = EpreuveClasse::factory()->create(['statut_saisie' => EtatSaisie::Soumise]);
        $feuille->examen->update(['statut' => StatutExamen::Ouvert, 'configuration_validee_le' => null]);

        Livewire::test(DetailNotes::class, ['classe' => (string) $feuille->id])
            ->call('valider')
            ->assertHasErrors('general')
            ->assertDontSee('La configuration de l’examen a changé : validez-la d’abord.')
            ->assertDispatched('toast', function (string $event, array $params) use ($feuille): bool {
                return $params['etat'] === 'danger'
                    && $params['message'] === 'La configuration de l’examen a changé : validez-la d’abord.'
                    && $params['action']['libelle'] === 'Voir l’examen'
                    && $params['action']['url'] === route('administration.examens.show', $feuille->examen_id);
            });

        $this->assertSame(EtatSaisie::Soumise, $feuille->fresh()->statut_saisie);
    }

    public function test_un_refus_de_regles_de_calcul_propose_la_configuration(): void
    {
        $prepare = Messages::depuisRefus(ValidationException::withMessages([
            'parametres' => 'Définissez d’abord les règles de calcul de l’établissement.',
        ]));

        $this->assertSame('Définissez d’abord les règles de calcul de l’établissement.', $prepare['message']);
        $this->assertSame('Voir les règles de calcul', $prepare['action']['libelle']);
        $this->assertSame(route('administration.configuration.index', ['onglet' => 'calcul']), $prepare['action']['url']);
    }
}
