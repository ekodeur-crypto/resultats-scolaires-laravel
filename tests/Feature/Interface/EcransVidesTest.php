<?php

namespace Tests\Feature\Interface;

use App\Models\Eleve;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Sans année scolaire, l'écran dit quoi faire et mène à la page suivante. */
class EcransVidesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sans_annee_l_accueil_propose_d_en_creer_une(): void
    {
        $this->connecter('proviseur');

        $this->get(route('administration.accueil'))
            ->assertOk()
            ->assertSee('Aucune année courante')
            ->assertSee('Créer une année scolaire')
            ->assertSee('href="'.route('administration.annees.create').'"', false)
            ->assertSee('Réduire le menu');
    }

    public function test_la_liste_des_annees_vide_mene_a_la_creation(): void
    {
        $this->connecter('proviseur');

        $this->get(route('administration.annees.index'))
            ->assertOk()
            ->assertSee('Aucune année scolaire')
            ->assertSee('href="'.route('administration.annees.create').'"', false);
    }

    public function test_un_enseignant_sans_classe_sait_qui_prevenir(): void
    {
        $this->connecter('enseignant');

        $this->get(route('enseignant.classes.index'))
            ->assertOk()
            ->assertSee('adressez-vous à l’administration');
    }

    public function test_un_parent_sans_enfant_est_oriente_vers_les_notifications(): void
    {
        $this->connecter('parent');

        $this->get(route('parent.enfants'))
            ->assertOk()
            ->assertSee('Aucun enfant associé')
            ->assertSee('href="'.route('parent.notifications').'"', false);
    }

    public function test_un_eleve_sans_resultat_est_oriente_vers_les_notifications(): void
    {
        $compte = $this->connecter('eleve');
        Eleve::factory()->create(['user_id' => $compte->id]);

        $this->get(route('eleve.accueil'))
            ->assertOk()
            ->assertSee('Aucun résultat publié')
            ->assertSee('href="'.route('eleve.notifications.index').'"', false);
    }

    public function test_sans_annee_les_promotions_proposent_d_en_creer_une(): void
    {
        $this->connecter('proviseur');

        $this->get(route('administration.annees.promotions'))
            ->assertOk()
            ->assertSee('Aucune année scolaire')
            ->assertSee('href="'.route('administration.annees.create').'"', false);
    }
}
