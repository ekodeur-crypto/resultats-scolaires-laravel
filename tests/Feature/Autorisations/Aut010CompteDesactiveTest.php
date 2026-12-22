<?php

namespace Tests\Feature\Autorisations;

use App\Enums\StatutCompte;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** AUT-010 : un utilisateur désactivé ne peut plus effectuer d'opération (SEC-007). */
class Aut010CompteDesactiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_compte_desactive_en_cours_de_session_perd_l_acces_a_la_requete_suivante(): void
    {
        $compte = $this->connecter('proviseur');
        $this->get(route('administration.accueil'))->assertOk();

        $compte->forceFill(['statut' => StatutCompte::Desactive])->save();

        $this->post(route('administration.notes.valider', '5e-a'))->assertRedirect(route('connexion.compte-desactive'));
        $this->assertGuest();
    }

    /** Une action Livewire passe par une autre adresse : elle doit rejouer les mêmes contrôles. */
    public function test_une_action_livewire_est_refusee_des_que_le_compte_est_desactive(): void
    {
        $compte = $this->connecter('proviseur');
        $page = $this->get(route('administration.eleves.index'))->assertOk()->getContent();
        preg_match('/wire:snapshot="([^"]+)"/', $page, $trouve);
        $action = fn () => $this->withHeaders(['X-Livewire' => '1'])->postJson(Livewire::getUpdateUri(), [
            '_token' => csrf_token(),
            'components' => [['snapshot' => html_entity_decode($trouve[1], ENT_QUOTES), 'updates' => (object) [], 'calls' => []]],
        ]);

        $action()->assertOk();
        // Chaque vraie requête repart d'un état neuf ; ici les deux partagent le même processus.
        Livewire::flushState();

        $compte->forceFill(['statut' => StatutCompte::Desactive])->save();
        $refus = $action();

        $refus->assertRedirect(route('connexion.compte-desactive'));
        $this->assertGuest();
    }
}
