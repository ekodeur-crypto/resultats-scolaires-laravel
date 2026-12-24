<?php

namespace Tests\Feature\Recette;

use App\Actions\Sauvegardes\DeclencherSauvegarde;
use App\Actions\Sauvegardes\RestaurerSauvegarde;
use App\Enums\OperationCritique;
use App\Enums\ResultatOperation;
use App\Enums\StatutCompte;
use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Models\JournalAudit;
use App\Models\Restauration;
use App\Models\Sauvegarde;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Sauvegardes\Coffre;
use App\Support\Sauvegardes\Contenu;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ExecuteActions;
use Tests\Concerns\UtiliseDesSauvegardes;
use Tests\TestCase;

/**
 * F-SAU-005, RB-SAU-005, RB-SAU-006, REC-026, AUT-014. Sans la transaction habituelle des tests : SQLite n'y suspend pas
 * les clés étrangères, comme il le fait en vrai.
 */
class Rec026RestaurationTest extends TestCase
{
    use DatabaseMigrations, ExecuteActions, UtiliseDesSauvegardes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proviseur = $this->connecter('proviseur');
        $this->proviseur->forceFill(['password' => 'mot-de-passe-1', 'identifiant' => 'directeur'])->save();
        $this->preparerSauvegardes();
        Artisan::call('sauvegardes:autoriser-restauration', ['identifiant' => 'directeur']);
    }

    private function restaurer(Sauvegarde $sauvegarde): Restauration
    {
        return $this->fait(RestaurerSauvegarde::class, $sauvegarde, 'mot-de-passe-1', 'Mauvaise importation');
    }

    /** @return array<string, list<array<string, mixed>>> tout, sauf les registres et « rester connecté », vidé exprès */
    private function photo(): array
    {
        $photo = [];

        foreach (array_diff(Contenu::tables(), Contenu::REGISTRES) as $table) {
            $photo[$table] = DB::table($table)->get()->map(fn (object $l): array => array_diff_key((array) $l, ['remember_token' => 1]))->sort()->values()->all();
        }

        return $photo;
    }

    public function test_rec_026_les_donnees_reviennent_et_la_trace_reste(): void
    {
        $eleve = Eleve::factory()->create(['nom' => 'Mensah', 'prenoms' => "Élodie d'Almeida"]);
        AnneeScolaire::factory()->courante()->create();
        Storage::disk('public')->put('logos/ecole.png', "\x89PNG\x00\xff");
        $avant = $this->photo();
        $sauvegarde = $this->fait(DeclencherSauvegarde::class);

        $eleve->update(['nom' => 'Erreur']);
        Eleve::factory()->create();
        Storage::disk('public')->delete('logos/ecole.png');
        Journal::operation('test.apres', 'x:1', $this->proviseur);
        $restauration = $this->restaurer($sauvegarde);

        $this->assertEquals($avant, $this->photo());
        $this->assertSame("\x89PNG\x00\xff", Storage::disk('public')->get('logos/ecole.png'));
        // Le journal ne revient pas en arrière.
        $this->assertSame(1, JournalAudit::where('operation', 'test.apres')->count());
        $this->assertSame(1, JournalAudit::where(['operation' => 'sauvegardes.restaurer', 'motif' => 'Mauvaise importation', 'resultat' => ResultatOperation::Reussi])->count());
        $this->assertSame([$this->proviseur->id, 'Mauvaise importation', OperationCritique::Restauration], [$restauration->auteur_id, $restauration->motif, $restauration->copie->operation]);
        $this->assertFalse(app()->isDownForMaintenance());

        // La copie de sécurité ramène l'état d'avant la restauration.
        $this->restaurer($restauration->copie);
        $this->assertSame('Erreur', $eleve->fresh()->nom);
    }

    public function test_la_cle_se_cree_une_seule_fois(): void
    {
        config(['sauvegardes.cle' => null]);
        mkdir($this->dossier, recursive: true);
        file_put_contents($this->dossier.'/.env', "APP_NAME=Test\nSAUVEGARDE_CLE=\nAUTRE=1\n");
        $this->app->useEnvironmentPath($this->dossier);
        $this->artisan('sauvegardes:creer-cle')->assertSuccessful();
        $env = file_get_contents($this->dossier.'/.env');

        $this->assertMatchesRegularExpression('#^APP_NAME=Test\nSAUVEGARDE_CLE=[A-Za-z0-9+/]{43}=\nAUTRE=1\n$#D', $env);
        $this->artisan('sauvegardes:creer-cle')->assertFailed();
        $this->assertStringEqualsFile($this->dossier.'/.env', $env);
    }

    public function test_les_comptes_recents_restent_coupes(): void
    {
        $parti = User::factory()->create();
        $sauvegarde = $this->fait(DeclencherSauvegarde::class);
        $parti->forceFill(['statut' => StatutCompte::Suspendu])->save();
        $nouveau = User::factory()->create();
        Journal::operation('test.apres', 'x:1', $nouveau);
        DB::table('sessions')->insert(['id' => 's', 'user_id' => $parti->id, 'payload' => '', 'last_activity' => 1]);
        $this->restaurer($sauvegarde);

        $this->assertSame([StatutCompte::Suspendu, StatutCompte::Desactive], [$parti->fresh()->statut, $nouveau->fresh()->statut]);
        $this->assertSame($nouveau->id, JournalAudit::where('operation', 'test.apres')->sole()->user_id);
        $this->assertSame(0, DB::table('sessions')->count());
    }

    /** Une erreur au milieu : les données d'avant sont intactes, l'échec est inscrit. */
    public function test_un_echec_au_milieu_ne_change_rien(): void
    {
        Eleve::factory()->create();
        $sauvegarde = $this->fait(DeclencherSauvegarde::class);
        $lignes = iterator_to_array(Coffre::lire($this->chemin($sauvegarde)), false);
        // Une ligne de la dernière table qui ne peut pas s'enregistrer, dans un fichier par ailleurs valable.
        $rang = array_key_last(array_filter($lignes, fn (string $l): bool => str_starts_with($l, '{"table":"users"')));
        $lignes[$rang] = str_replace('"identifiant"', '"colonne_inconnue"', $lignes[$rang]);
        Coffre::ecrire($this->chemin($sauvegarde), $lignes);
        $sauvegarde->update(['empreinte' => hash_file('sha256', $this->chemin($sauvegarde))]);
        Eleve::factory()->create(['nom' => 'Après']);
        $avant = $this->photo();

        $this->erreurSur('sauvegarde', fn () => $this->restaurer($sauvegarde));

        $this->assertEquals($avant, $this->photo());
        $this->assertSame(ResultatOperation::Echoue, Restauration::sole()->resultat);
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_une_sauvegarde_abimee_ou_d_une_autre_version_est_refusee(): void
    {
        $sauvegarde = $this->fait(DeclencherSauvegarde::class);
        DB::table('migrations')->insert(['migration' => '2099_01_01_000000_future', 'batch' => 9]);
        $this->erreurSur('sauvegarde', fn () => $this->restaurer($sauvegarde));
        DB::table('migrations')->where('migration', '2099_01_01_000000_future')->delete();
        $this->assertSame(1, Sauvegarde::count());

        file_put_contents($this->chemin($sauvegarde), 'x', FILE_APPEND);
        $this->erreurSur('sauvegarde', fn () => $this->restaurer($sauvegarde->fresh()));
        $this->assertSame(2, Restauration::where('resultat', ResultatOperation::Echoue)->count());
    }

    /** Un serveur neuf : le fichier n'est pas au registre, il remplace tout, journaux compris. */
    public function test_reconstruire_la_plateforme_depuis_un_fichier(): void
    {
        $eleve = Eleve::factory()->create(['nom' => 'Mensah']);
        $sauvegarde = $this->fait(DeclencherSauvegarde::class);
        $fichier = $this->dossier.'/venu-d-ailleurs';
        copy($this->chemin($sauvegarde), $fichier);
        $journal = JournalAudit::where('operation', '!=', 'sauvegardes.declencher')->count();

        $this->artisan('migrate:fresh');
        $this->artisan('sauvegardes:restaurer', ['fichier' => $fichier])
            ->expectsQuestion('Motif de la restauration', 'Serveur en panne')->expectsConfirmation('Continuer ?', 'yes')->assertSuccessful();

        $this->assertSame('Mensah', $eleve->fresh()->nom);
        $this->assertSame(['Serveur en panne', null], [Restauration::sole()->motif, Restauration::sole()->auteur_id]);
        $this->assertSame($journal, JournalAudit::whereNotIn('operation', ['sauvegardes.declencher', 'sauvegardes.restaurer'])->count());
    }

    /** Une copie gardée ailleurs, dont l'original a été retiré du serveur : ses données reviennent, le registre reste. */
    public function test_restaurer_depuis_une_copie_dont_l_original_est_retire(): void
    {
        $eleve = Eleve::factory()->create(['nom' => 'Mensah']);
        $sauvegarde = $this->fait(DeclencherSauvegarde::class);
        $copie = $this->dossier.'/'.$sauvegarde->fichier;
        copy($this->chemin($sauvegarde), $copie);
        unlink($this->chemin($sauvegarde));
        $sauvegarde->update(['retiree_le' => now()]);
        $eleve->update(['nom' => 'Erreur']);
        Journal::operation('test.apres', 'x:1', $this->proviseur);
        $restaurer = fn () => $this->artisan('sauvegardes:restaurer', ['fichier' => $copie])
            ->expectsQuestion('Motif de la restauration', 'Fichier perdu')->expectsConfirmation('Continuer ?', 'yes');

        $restaurer()->assertSuccessful();
        $this->assertSame(['Mensah', 1], [$eleve->fresh()->nom, JournalAudit::where('operation', 'test.apres')->count()]);
        $this->assertSame([$sauvegarde->id, true], [Restauration::sole()->sauvegarde_id, $sauvegarde->fresh()->utilisable()]);

        // Le même nom, mais un autre contenu : ce n'est pas cette sauvegarde.
        file_put_contents($copie, 'x', FILE_APPEND);
        $restaurer()->assertFailed();
        $this->assertSame('Mensah', $eleve->fresh()->nom);
    }
}
