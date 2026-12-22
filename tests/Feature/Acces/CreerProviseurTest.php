<?php

namespace Tests\Feature\Acces;

use App\Models\JournalAudit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Premier compte proviseur (F-ADM-001). */
class CreerProviseurTest extends TestCase
{
    use RefreshDatabase;

    private function lancer(string $confirmation = 'un-long-secret')
    {
        return $this->artisan('plateforme:creer-proviseur')
            ->expectsQuestion('Nom complet', 'Marie D.')
            ->expectsQuestion('Identifiant de connexion', 'marie')
            ->expectsQuestion('Mot de passe', 'un-long-secret')
            ->expectsQuestion('Confirmez le mot de passe', $confirmation);
    }

    public function test_le_premier_proviseur_est_cree_et_trace_sans_son_mot_de_passe(): void
    {
        $this->lancer()->assertSuccessful()->run();

        $this->assertTrue(User::sole()->can('annees.cloturer'));
        $this->assertStringNotContainsString('un-long-secret', JournalAudit::sole()->toJson());
        $this->post(route('connexion.store'), ['identifiant' => 'marie', 'password' => 'un-long-secret']);
        $this->assertAuthenticated();
    }

    public function test_un_second_proviseur_est_refuse(): void
    {
        $this->lancer()->run();

        $this->artisan('plateforme:creer-proviseur')->assertFailed();
        $this->assertSame(1, User::count());
    }

    public function test_deux_mots_de_passe_differents_ne_creent_rien(): void
    {
        $this->lancer('autre')->assertFailed()->run();

        $this->assertSame(0, User::count());
    }
}
