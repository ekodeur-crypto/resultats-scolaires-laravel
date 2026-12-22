<?php

namespace Tests\Feature\Autorisations;

use App\Enums\StatutAffectation;
use App\Enums\StatutAssociation;
use App\Enums\StatutCompte;
use App\Enums\StatutInscription;
use App\Enums\TypePerimetre;
use App\Models\Affectation;
use App\Models\AssociationParentale;
use App\Models\ClasseAnnuelle;
use App\Models\Delegation;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Inscription;
use App\Models\ParentEleve;
use App\Models\Perimetre;
use App\Models\ProfilAdministratif;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\MatricePermissions;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Règle centrale : compte actif, permission, périmètre (MP-001 § 2.1, SEC-001, SEC-003, SEC-008). */
class AutorisationTest extends TestCase
{
    use RefreshDatabase;

    /** Contrôle fait sur un compte relu en base, comme à chaque requête. */
    private function peut(User $compte, string $permission, ?Model $ressource = null): bool
    {
        return $compte->fresh()->can($permission, $ressource ?? []);
    }

    private function inscrit(ClasseAnnuelle $classe, StatutInscription $statut = StatutInscription::Validee): Eleve
    {
        return Inscription::factory()->create([
            'classe_annuelle_id' => $classe->id,
            'annee_scolaire_id' => $classe->annee_scolaire_id,
            'statut' => $statut,
        ])->eleve;
    }

    /** @param  list<string>  $permissions */
    private function delegation(User $compte, array $permissions, array $dates = []): Delegation
    {
        $delegation = Delegation::factory()->create(['delegataire_id' => $compte->id, ...$dates]);
        $delegation->permissions()->attach(Permission::whereIn('name', $permissions)->pluck('id'));

        return $delegation;
    }

    public function test_un_compte_suspendu_ou_desactive_n_a_plus_aucun_droit(): void
    {
        $compte = $this->connecter('proviseur');
        $this->assertTrue($this->peut($compte, 'notes.valider'));

        foreach ([StatutCompte::Desactive, StatutCompte::Suspendu] as $statut) {
            $compte->forceFill(['statut' => $statut])->save();
            $this->assertFalse($this->peut($compte, 'notes.valider'));
        }
    }

    public function test_le_proviseur_atteint_tout_l_etablissement_mais_ne_restaure_pas_d_office(): void
    {
        $compte = $this->connecter('proviseur');

        $this->assertTrue($this->peut($compte, 'eleves.consulter', Eleve::factory()->create()));
        $this->assertFalse($this->peut($compte, 'sauvegardes.restaurer'));
    }

    /** AUT-001, AUT-013 : seules les affectations en cours ouvrent une classe et ses élèves. */
    public function test_l_enseignant_n_atteint_que_ses_classes_affectees(): void
    {
        $compte = $this->connecter('enseignant');
        $fiche = Enseignant::factory()->create(['user_id' => $compte->id]);
        $affectation = Affectation::factory()->create(['enseignant_id' => $fiche->id]);
        $classe = $affectation->classeAnnuelle;
        $eleve = $this->inscrit($classe);
        $autre = Affectation::factory()->create();

        $this->assertTrue($this->peut($compte, 'statistiques.consulter_classe', $classe));
        $this->assertTrue($this->peut($compte, 'eleves.consulter', $eleve));
        $this->assertTrue($this->peut($compte, 'notes.saisir', $affectation));

        $this->assertFalse($this->peut($compte, 'statistiques.consulter_classe', $autre->classeAnnuelle));
        $this->assertFalse($this->peut($compte, 'eleves.consulter', $this->inscrit($autre->classeAnnuelle)));
        $this->assertFalse($this->peut($compte, 'eleves.consulter', $this->inscrit($classe, StatutInscription::Annulee)));
        $this->assertFalse($this->peut($compte, 'notes.saisir', $autre));

        $affectation->update(['statut' => StatutAffectation::Terminee]);
        $this->assertFalse($this->peut($compte, 'notes.saisir', $affectation));
        $this->assertFalse($this->peut($compte, 'eleves.consulter', $eleve));
    }

    /** AUT-004, AUT-005 */
    public function test_le_parent_n_atteint_que_ses_enfants_associes(): void
    {
        $compte = $this->connecter('parent');
        $association = AssociationParentale::factory()->create([
            'parent_id' => ParentEleve::factory()->create(['user_id' => $compte->id])->id,
            'statut' => StatutAssociation::Active,
        ]);

        $this->assertTrue($this->peut($compte, 'parents.consulter_enfants', $association->eleve));
        $this->assertFalse($this->peut($compte, 'parents.consulter_enfants', AssociationParentale::factory()->create()->eleve));

        $association->update(['statut' => StatutAssociation::Retiree]);
        $this->assertFalse($this->peut($compte, 'parents.consulter_enfants', $association->eleve));
    }

    public function test_l_eleve_n_atteint_que_son_dossier(): void
    {
        $compte = $this->connecter('eleve');

        $this->assertTrue($this->peut($compte, 'eleves.consulter', Eleve::factory()->create(['user_id' => $compte->id])));
        $this->assertFalse($this->peut($compte, 'eleves.consulter', Eleve::factory()->create()));
    }

    public function test_l_administrateur_delegue_sans_perimetre_n_atteint_aucune_donnee(): void
    {
        $compte = $this->connecter('administrateur_delegue');
        $eleve = $this->inscrit($classe = ClasseAnnuelle::factory()->create());

        $this->assertTrue($this->peut($compte, 'eleves.consulter'));
        $this->assertFalse($this->peut($compte, 'eleves.consulter', $eleve));

        $perimetre = Perimetre::factory()->create([
            'user_id' => $compte->id,
            'delegation_id' => null,
            'role_id' => Role::findByName('administrateur_delegue')->id,
            'type' => TypePerimetre::Niveau,
            'niveau_id' => $classe->niveau_id,
        ]);
        $this->assertTrue($this->peut($compte, 'eleves.consulter', $eleve));
        $this->assertFalse($this->peut($compte, 'eleves.consulter', $this->inscrit(ClasseAnnuelle::factory()->create())));

        $perimetre->update(['revoque_le' => now()->subMinute()]);
        $this->assertFalse($this->peut($compte, 'eleves.consulter', $eleve));
    }

    /** AUT-008, SEC-008 : la délégation ne vaut que pour sa durée et son périmètre. */
    public function test_une_delegation_donne_le_droit_dans_son_perimetre_jusqu_a_sa_fin(): void
    {
        $compte = $this->connecter('administrateur_delegue');
        $classe = ClasseAnnuelle::factory()->create();
        $this->assertFalse($this->peut($compte, 'notes.valider'));

        $delegation = $this->delegation($compte, ['notes.valider']);
        Perimetre::factory()->create([
            'delegation_id' => $delegation->id,
            'user_id' => $compte->id,
            'type' => TypePerimetre::Classe,
            'classe_annuelle_id' => $classe->id,
        ]);

        $this->assertTrue($this->peut($compte, 'notes.valider', $classe));
        $this->assertFalse($this->peut($compte, 'notes.valider', ClasseAnnuelle::factory()->create()));
        $this->assertFalse($this->peut($compte, 'notes.verrouiller'));

        $this->travelTo($delegation->fin);
        $this->assertFalse($this->peut($compte, 'notes.valider'));
    }

    public function test_une_delegation_a_venir_ou_revoquee_ne_donne_rien(): void
    {
        $compte = $this->connecter('administrateur_delegue');
        $this->delegation($compte, ['notes.valider'], ['debut' => now()->addDay()]);
        $this->delegation($compte, ['notes.valider'], ['revoquee_le' => now()->subMinute()]);

        $this->assertFalse($this->peut($compte, 'notes.valider'));
    }

    public function test_un_profil_administratif_desactive_ne_donne_plus_de_droit(): void
    {
        $role = Role::findOrCreate('censeur', 'web');
        $compte = $this->connecter('administrateur_delegue')->syncRoles($role);
        $this->seed(RolesEtPermissionsSeeder::class);
        $role->givePermissionTo('notes.valider');
        $profil = ProfilAdministratif::factory()->create(['role_id' => $role->id, 'actif' => true]);

        $this->assertTrue($this->peut($compte, 'notes.valider'));
        $profil->update(['actif' => false]);
        $this->assertFalse($this->peut($compte, 'notes.valider'));
    }

    /** SEC-003 : une liste est filtrée dans la requête, avec la même règle que le contrôle unitaire. */
    public function test_une_liste_ne_contient_que_le_perimetre(): void
    {
        $compte = $this->connecter('enseignant');
        $affectation = Affectation::factory()->create([
            'enseignant_id' => Enseignant::factory()->create(['user_id' => $compte->id])->id,
        ]);
        $eleve = $this->inscrit($affectation->classeAnnuelle);
        $this->inscrit(ClasseAnnuelle::factory()->create());

        $this->assertSame([$eleve->id], Autorisation::limiter(Eleve::query(), $compte, 'eleves.consulter')->pluck('id')->all());
        $this->assertSame(0, Autorisation::limiter(Eleve::query(), $compte, 'eleves.modifier')->count());
    }

    /** Décision 0009 : consultations d'office, jamais les autres lignes « C ». */
    public function test_l_enseignant_consulte_sans_pouvoir_agir(): void
    {
        $compte = $this->connecter('enseignant');

        foreach (MatricePermissions::CONSULTATIONS_ENSEIGNANT as $permission) {
            $this->assertSame('C', MatricePermissions::niveau($permission, 'enseignant'));
            $this->assertTrue($this->peut($compte, $permission), $permission);
        }

        foreach (['deliberations.proposer', 'resultats.exporter', 'examens.enregistrer_absences', 'publications.publier'] as $permission) {
            $this->assertFalse($this->peut($compte, $permission), $permission);
        }
    }

    public function test_la_migration_complete_un_role_enseignant_deja_en_base(): void
    {
        $this->connecter('enseignant');
        Role::findByName('enseignant')->revokePermissionTo(MatricePermissions::CONSULTATIONS_ENSEIGNANT);

        (require database_path('migrations/2026_12_22_150000_accorder_consultations_enseignant.php'))->up();

        $this->assertEqualsCanonicalizing(
            MatricePermissions::accordeesA('enseignant'),
            Role::findByName('enseignant')->permissions()->pluck('name')->all(),
        );
    }
}
