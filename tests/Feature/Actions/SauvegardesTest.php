<?php

namespace Tests\Feature\Actions;

use App\Actions\Sauvegardes\DeclencherSauvegarde;
use App\Actions\Sauvegardes\ReglerSauvegardes;
use App\Actions\Sauvegardes\VerifierSauvegarde;
use App\Enums\EtatSauvegarde;
use App\Enums\OperationCritique;
use App\Enums\OrigineSauvegarde;
use App\Models\Eleve;
use App\Models\JournalAudit;
use App\Models\ReglageSauvegarde;
use App\Models\Sauvegarde;
use App\Support\Autorisation\Cible;
use App\Support\Sauvegardes\Coffre;
use App\Support\Sauvegardes\Fabrique;
use App\Support\Sauvegardes\Registre;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ExecuteActions;
use Tests\Concerns\UtiliseDesSauvegardes;
use Tests\TestCase;

/** F-SAU-001 à 004, F-SAU-006, RB-SAU-001 à 004. */
class SauvegardesTest extends TestCase
{
    use ExecuteActions, RefreshDatabase, UtiliseDesSauvegardes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proviseur = $this->connecter('proviseur');
        $this->preparerSauvegardes();
    }

    public function test_une_sauvegarde_est_complete_chiffree_et_verifiee(): void
    {
        Eleve::factory()->create(['nom' => 'Mensah-Unique']);
        $sauvegarde = $this->fait(DeclencherSauvegarde::class);

        $this->assertTrue($sauvegarde->utilisable());
        $this->assertSame([filesize($this->chemin($sauvegarde)), hash_file('sha256', $this->chemin($sauvegarde))], [$sauvegarde->taille, $sauvegarde->empreinte]);
        $this->assertStringContainsString('Mensah-Unique', implode("\n", iterator_to_array(Coffre::lire($this->chemin($sauvegarde)), false)));
        $brut = file_get_contents($this->chemin($sauvegarde));
        $this->assertStringNotContainsString('Mensah-Unique', $brut.@gzdecode($brut));
        $this->assertSame(1, JournalAudit::where(['operation' => 'sauvegardes.declencher', 'user_id' => $this->proviseur->id])->count());
    }

    public function test_un_fichier_abime_coupe_ou_d_une_autre_cle_est_refuse(): void
    {
        $chemin = $this->chemin($this->fait(DeclencherSauvegarde::class));
        $bon = file_get_contents($chemin);
        $milieu = intdiv(strlen($bon), 2);
        $lire = fn () => iterator_count(Coffre::lire($chemin));
        $change = $bon;
        $change[$milieu] = chr(ord($bon[$milieu]) ^ 1);

        foreach ([$change, substr($bon, 0, $milieu), substr($bon, 0, -1), $bon.'x', 'autre chose', ''] as $abime) {
            file_put_contents($chemin, $abime);
            $this->assertThrows($lire, \RuntimeException::class);
        }

        file_put_contents($chemin, $bon);
        $this->assertGreaterThan(80, $lire());
        config(['sauvegardes.cle' => base64_encode(str_repeat('x', 32))]);
        $this->assertThrows($lire, \RuntimeException::class);
    }

    public function test_une_sauvegarde_abimee_ne_peut_plus_servir(): void
    {
        $sauvegarde = $this->fait(DeclencherSauvegarde::class);
        $this->assertTrue($this->fait(VerifierSauvegarde::class, $sauvegarde));
        file_put_contents($this->chemin($sauvegarde), 'x', FILE_APPEND);

        $this->assertFalse($this->fait(VerifierSauvegarde::class, $sauvegarde));
        $this->assertSame([EtatSauvegarde::Echec, false], [$sauvegarde->fresh()->etat, $sauvegarde->fresh()->utilisable()]);
        unlink($this->chemin($sauvegarde));
        $this->assertFalse($this->fait(VerifierSauvegarde::class, $sauvegarde));
    }

    /** Un échec se voit : une ligne au registre, avec une raison lisible. */
    public function test_sans_cle_la_sauvegarde_echoue_et_le_dit(): void
    {
        config(['sauvegardes.cle' => null]);
        $this->erreurSur('sauvegarde', fn () => $this->fait(DeclencherSauvegarde::class));

        $echec = Sauvegarde::sole();
        $this->assertSame([EtatSauvegarde::Echec, null], [$echec->etat, $echec->fichier]);
        $this->assertStringContainsString('La clé des sauvegardes manque', $echec->erreur);
    }

    /** F-SAU-003 : la ligne reste, le fichier part ; les manuelles n'effacent pas les automatiques. */
    public function test_seules_les_plus_recentes_sont_gardees(): void
    {
        $this->fait(ReglerSauvegardes::class, ['actives' => true, 'heure' => '03:30', 'nombre_gardees' => 2, 'operations' => ['activation_annee']]);
        $nuit = Fabrique::creer(OrigineSauvegarde::Automatique);
        $manuelles = collect(range(1, 3))->map(fn () => $this->fait(DeclencherSauvegarde::class));

        $this->assertSame([true, false, false], $manuelles->map(fn ($s) => $s->fresh()->retiree_le !== null)->all());
        $this->assertSame([false, true, true, true], [is_file($this->chemin($manuelles[0])), is_file($this->chemin($manuelles[1])), is_file($this->chemin($manuelles[2])), is_file($this->chemin($nuit))]);
        $this->erreurSur('sauvegarde', fn () => $this->fait(VerifierSauvegarde::class, $manuelles[0]->fresh()));
    }

    public function test_la_sauvegarde_du_jour_se_fait_une_fois_a_son_heure(): void
    {
        $compter = fn (): int => Sauvegarde::where('origine', OrigineSauvegarde::Automatique)->count();
        $this->travelTo('2026-12-10 02:10:00');
        $this->artisan('sauvegardes:automatique')->assertSuccessful();
        $this->artisan('sauvegardes:automatique')->assertSuccessful();
        $this->assertSame(1, $compter());

        $this->travelTo('2026-12-11 01:45:00');
        $this->artisan('sauvegardes:automatique')->assertSuccessful();
        $this->assertSame(1, $compter());

        // Un serveur éteint à 2 h rattrape sa sauvegarde plus tard.
        $this->travelTo('2026-12-11 09:00:00');
        $this->artisan('sauvegardes:automatique')->assertSuccessful();
        $this->assertSame(2, $compter());

        ReglageSauvegarde::factory()->create(['actives' => false]);
        $this->travelTo('2026-12-12 09:00:00');
        $this->artisan('sauvegardes:automatique')->assertSuccessful();
        $this->assertSame(2, $compter());
    }

    public function test_un_echec_automatique_se_retente_trois_fois(): void
    {
        config(['sauvegardes.cle' => null]);
        $this->travelTo('2026-12-10 03:00:00');

        for ($i = 0; $i < 5; $i++) {
            $this->artisan('sauvegardes:automatique')->run();
        }

        $this->assertSame(3, Sauvegarde::count());
    }

    public function test_les_reglages_sont_controles_et_les_operations_critiques_restent_protegees(): void
    {
        $bons = ['actives' => true, 'heure' => '02:00', 'nombre_gardees' => 30, 'operations' => []];
        $this->erreurSur('heure', fn () => $this->fait(ReglerSauvegardes::class, ['heure' => '25:00'] + $bons));
        $this->erreurSur('nombre_gardees', fn () => $this->fait(ReglerSauvegardes::class, ['nombre_gardees' => 0] + $bons));
        $reglage = $this->fait(ReglerSauvegardes::class, $bons);
        $this->fait(ReglerSauvegardes::class, ['nombre_gardees' => 10] + $bons);

        $this->assertSame([1, 10], [ReglageSauvegarde::count(), ReglageSauvegarde::actuel()->nombre_gardees]);
        $this->assertSame([true, true, false, false], array_map($reglage->precede(...), OperationCritique::cases()));
    }

    public function test_les_droits(): void
    {
        $sauvegarde = $this->fait(DeclencherSauvegarde::class);
        $delegue = $this->delegue(Cible::etablissement(), 'sauvegardes.consulter', 'sauvegardes.declencher');

        $this->assertSame(1, Registre::sauvegardes($delegue)->count());
        $this->assertTrue(app(DeclencherSauvegarde::class)->executer($delegue)->utilisable());
        $this->interdit($delegue, VerifierSauvegarde::class, $sauvegarde);
        $this->interdit($this->connecter('enseignant'), DeclencherSauvegarde::class);
        $this->assertThrows(fn () => Registre::restaurations($delegue), AuthorizationException::class);
        $this->assertSame(0, Registre::restaurations($this->proviseur)->count());
        $this->assertFalse(Registre::emplacementSepare());
    }
}
