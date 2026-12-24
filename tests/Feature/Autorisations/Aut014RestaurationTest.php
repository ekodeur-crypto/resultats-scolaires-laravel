<?php

namespace Tests\Feature\Autorisations;

use App\Actions\Administration\Droits\AttribuerPermission;
use App\Actions\Sauvegardes\RestaurerSauvegarde;
use App\Enums\ResultatOperation;
use App\Models\JournalAudit;
use App\Models\Restauration;
use App\Models\Sauvegarde;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\Cible;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ExecuteActions;
use Tests\Concerns\UtiliseDesSauvegardes;
use Tests\TestCase;

class Aut014RestaurationTest extends TestCase
{
    use ExecuteActions, RefreshDatabase, UtiliseDesSauvegardes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proviseur = $this->connecter('proviseur');
        $this->proviseur->forceFill(['password' => 'mot-de-passe-1', 'identifiant' => 'directeur'])->save();
        $this->preparerSauvegardes();
    }

    public function test_aut_014_un_administrateur_delegue_ne_restaure_pas(): void
    {
        $sauvegarde = Sauvegarde::factory()->create();
        $delegue = $this->delegue(Cible::etablissement(), 'sauvegardes.consulter', 'sauvegardes.verifier');
        $delegue->forceFill(['identifiant' => 'adjoint'])->save();

        $this->interdit($delegue, RestaurerSauvegarde::class, $sauvegarde, 'password', 'Essai');
        $this->assertSame([$delegue->id, ResultatOperation::Refuse], array_values(JournalAudit::where('operation', 'sauvegardes.restaurer')->sole()->only(['user_id', 'resultat'])));
        // Ni le proviseur ni le serveur ne peuvent lui donner ce droit (MP-001 § 3.17).
        $this->interdit($this->proviseur, AttribuerPermission::class, $delegue, 'sauvegardes.restaurer', [Cible::etablissement()]);
        $this->artisan('sauvegardes:autoriser-restauration', ['identifiant' => 'adjoint'])->assertFailed();
        $this->assertSame(0, Restauration::count());
    }

    /** Décision 0016, V3 : personne au départ, pas même le proviseur. */
    public function test_le_droit_se_donne_et_se_retire_sur_le_serveur(): void
    {
        $peut = fn (): bool => Autorisation::peutPartout($this->proviseur->fresh(), 'sauvegardes.restaurer');
        $this->assertFalse($peut());
        $this->artisan('sauvegardes:autoriser-restauration', ['identifiant' => 'directeur'])->assertSuccessful();
        $this->assertTrue($peut());
        $this->artisan('sauvegardes:autoriser-restauration', ['identifiant' => 'directeur', '--retirer' => true])->assertSuccessful();
        $this->assertFalse($peut());
        $this->artisan('sauvegardes:autoriser-restauration', ['identifiant' => 'inconnu'])->assertFailed();
        $this->assertSame(1, JournalAudit::where('operation', 'sauvegardes.autoriser_restauration')->count());
    }

    public function test_le_motif_et_le_mot_de_passe_sont_exiges(): void
    {
        $this->artisan('sauvegardes:autoriser-restauration', ['identifiant' => 'directeur']);
        $sauvegarde = Sauvegarde::factory()->create();
        $essayer = fn (string $mdp, string $motif = 'Erreur') => fn () => $this->fait(RestaurerSauvegarde::class, $sauvegarde, $mdp, $motif);
        $this->erreurSur('motif', $essayer('mot-de-passe-1', ' '));

        for ($i = 0; $i < 5; $i++) {
            $this->erreurSur('mot_de_passe', $essayer('faux'));
        }

        // Bloqué, même avec le bon mot de passe.
        $this->erreurSur('mot_de_passe', $essayer('mot-de-passe-1'));
        $this->assertStringNotContainsString('faux', JournalAudit::all()->toJson());
        $this->assertSame(0, Restauration::count());
    }
}
