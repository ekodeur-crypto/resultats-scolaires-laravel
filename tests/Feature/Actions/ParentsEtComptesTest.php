<?php

namespace Tests\Feature\Actions;

use App\Actions\Administration\Comptes\OuvrirCompte;
use App\Actions\Enseignants\RattacherCompte;
use App\Actions\Parents\AssocierParent;
use App\Actions\Parents\DissocierParent;
use App\Actions\Parents\EnregistrerParent;
use App\Enums\StatutAssociation;
use App\Models\AssociationParentale;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Inscription;
use App\Models\JournalAudit;
use App\Models\ParentEleve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\Cible;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ExecuteActions;
use Tests\TestCase;

/** Parents, associations et ouverture des comptes (F-PAR-001 à 004, F-ADM-005, RB-PAR-001 à 005). */
class ParentsEtComptesTest extends TestCase
{
    use ExecuteActions, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proviseur = $this->connecter('proviseur');
    }

    /** @return list<int> enfants que ce compte peut consulter */
    private function visibles(User $compte): array
    {
        return Autorisation::limiter(Eleve::query(), $compte->fresh(), 'parents.consulter_enfants')->orderBy('id')->pluck('id')->all();
    }

    /** F-PAR-004, RB-PAR-001, RB-PAR-003 : un compte, plusieurs enfants, plus rien après le retrait. */
    public function test_l_acces_du_parent_suit_ses_associations(): void
    {
        [$ama, $yao, $autre] = Eleve::factory(3)->create();
        $parent = $this->fait(EnregistrerParent::class, ['nom' => 'Mensah', 'prenoms' => 'Kofi', 'telephone' => '+228 90 11 22 33']);
        $this->erreurSur('compte', fn () => $this->fait(OuvrirCompte::class, $parent));

        $association = $this->fait(AssocierParent::class, $parent, $ama, ['lien' => 'pere']);
        $this->fait(AssocierParent::class, $parent, $yao, ['lien' => 'pere']);
        [$compte, $motDePasse] = $this->fait(OuvrirCompte::class, $parent);

        $this->assertSame('+22890112233', $compte->identifiant);
        $this->assertTrue(Hash::check($motDePasse, $compte->password));
        $this->assertTrue($compte->doit_changer_mot_de_passe);
        $this->assertSame([$ama->id, $yao->id], $this->visibles($compte));
        $this->erreurSur('compte', fn () => $this->fait(OuvrirCompte::class, $parent));

        $this->erreurSur('motif', fn () => $this->fait(DissocierParent::class, $association, ''));
        $this->fait(DissocierParent::class, $association, 'Erreur de dossier');
        $this->assertSame([$yao->id], $this->visibles($compte));
        $this->erreurSur('association', fn () => $this->fait(DissocierParent::class, $association, 'Encore'));

        // Réassocier crée une nouvelle ligne : l'ancienne reste (RB-PAR-005).
        $this->fait(AssocierParent::class, $parent, $ama, ['lien' => 'tuteur']);
        $this->assertSame(2, AssociationParentale::where('eleve_id', $ama->id)->count());
        $this->assertNotContains($autre->id, $this->visibles($compte));
    }

    public function test_un_eleve_a_plusieurs_responsables_mais_un_seul_contact_principal(): void
    {
        $eleve = Eleve::factory()->create();
        [$pere, $mere] = ParentEleve::factory(2)->create();
        $this->fait(AssocierParent::class, $pere, $eleve, ['lien' => 'pere', 'contact_principal' => true]);
        $this->fait(AssocierParent::class, $mere, $eleve, ['lien' => 'autre']);
        $this->fait(AssocierParent::class, $mere, $eleve, ['lien' => 'mere', 'contact_principal' => true]);

        $actives = $eleve->associationsParentales()->where('statut', StatutAssociation::Active)->get();
        $this->assertCount(2, $actives);
        $this->assertSame($mere->id, $actives->where('contact_principal', true)->sole()->parent_id);
        $this->assertSame(1, JournalAudit::where('operation', 'parents.modifier_association')->where('ressource', 'association_parentale:'.$actives->firstWhere('parent_id', $pere->id)->id)->count());
    }

    /** MP-001 § 3.5 : personne ne s'accorde l'accès à un élève. */
    public function test_personne_ne_s_associe_soi_meme(): void
    {
        $eleve = Eleve::factory()->create();
        $parent = User::factory()->create()->assignRole('parent');
        $dossier = ParentEleve::factory()->create(['user_id' => $parent->id]);
        $this->interdit($parent, AssocierParent::class, $dossier, $eleve, ['lien' => 'pere']);

        $dossierProviseur = ParentEleve::factory()->create(['user_id' => $this->proviseur->id]);
        $this->erreurSur('parent', fn () => $this->fait(AssocierParent::class, $dossierProviseur, $eleve, ['lien' => 'pere']));
    }

    public function test_un_parent_ne_modifie_que_son_dossier(): void
    {
        $parent = User::factory()->create()->assignRole('parent');
        $sien = ParentEleve::factory()->create(['user_id' => $parent->id]);
        $saisie = ['nom' => 'Mensah', 'prenoms' => 'Kofi', 'adresse' => 'Lomé'];

        app(EnregistrerParent::class)->executer($parent, $saisie, $sien);
        $this->assertSame('Lomé', $sien->fresh()->adresse);
        $this->interdit($parent, EnregistrerParent::class, $saisie, ParentEleve::factory()->create());
        $this->interdit($parent, EnregistrerParent::class, $saisie);
    }

    /** F-ADM-005, RB-PAR-004 : l'élève et le parent ont chacun leur compte, même avec un courriel partagé. */
    public function test_les_comptes_eleve_et_parent_restent_distincts(): void
    {
        $eleve = Eleve::factory()->create(['matricule' => '2026-00042', 'courriel' => 'Famille@exemple.tg']);
        $parent = ParentEleve::factory()->create(['telephone' => '90112233', 'courriel' => 'famille@exemple.tg']);
        $this->fait(AssocierParent::class, $parent, $eleve, ['lien' => 'mere']);

        [$compteEleve] = $this->fait(OuvrirCompte::class, $eleve);
        [$compteParent] = $this->fait(OuvrirCompte::class, $parent);

        $this->assertSame(['2026-00042', 'famille@exemple.tg'], [$compteEleve->identifiant, $compteEleve->email]);
        $this->assertSame(['90112233', null], [$compteParent->identifiant, $compteParent->email]);
        $this->assertTrue($compteEleve->hasRole('eleve') && $compteParent->hasRole('parent'));
        $this->assertSame([$eleve->id], Autorisation::limiter(Eleve::query(), $compteEleve->fresh(), 'eleves.consulter')->pluck('id')->all());
    }

    public function test_un_identifiant_absent_ou_pris_est_refuse_sans_creer_de_compte(): void
    {
        [$sansTelephone, $memeNumero] = [ParentEleve::factory()->create(), ParentEleve::factory()->create(['telephone' => '90 11 22 33'])];
        User::factory()->create(['identifiant' => '90112233']);

        foreach ([$sansTelephone, $memeNumero] as $parent) {
            $this->fait(AssocierParent::class, $parent, Eleve::factory()->create(), ['lien' => 'mere']);
        }

        $comptes = User::count();
        $this->erreurSur('telephone', fn () => $this->fait(OuvrirCompte::class, $sansTelephone));
        $this->erreurSur('identifiant', fn () => $this->fait(OuvrirCompte::class, $memeNumero));
        $this->assertSame($comptes, User::count());
    }

    public function test_un_compte_enseignant_s_ouvre_ou_se_rattache_une_seule_fois(): void
    {
        [$premier, $second] = Enseignant::factory(2)->create();
        $this->erreurSur('identifiant', fn () => $this->fait(OuvrirCompte::class, $premier));
        [$compte] = $this->fait(OuvrirCompte::class, $premier, 'k.mensah');
        $this->assertSame($compte->id, $premier->fresh()->user_id);

        $this->erreurSur('compte', fn () => $this->fait(RattacherCompte::class, $second, $compte));
        $this->erreurSur('compte', fn () => $this->fait(RattacherCompte::class, $second, User::factory()->create()->assignRole('parent')));
        $libre = User::factory()->create()->assignRole('enseignant');
        $this->fait(RattacherCompte::class, $second, $libre);
        $this->assertSame($libre->id, $second->fresh()->user_id);
    }

    public function test_un_delegue_n_agit_que_sur_les_eleves_de_son_perimetre(): void
    {
        [$sienne, $autre] = ClasseAnnuelle::factory(2)->create();
        [$ici, $ailleurs] = array_map(fn (ClasseAnnuelle $c): Eleve => Inscription::factory()->validee()
            ->create(['classe_annuelle_id' => $c->id, 'annee_scolaire_id' => $c->annee_scolaire_id])->eleve, [$sienne, $autre]);
        $delegue = $this->delegue(Cible::sur($sienne), 'parents.associer', 'utilisateurs.creer_compte_eleve');
        $parent = ParentEleve::factory()->create();

        $association = app(AssocierParent::class)->executer($delegue, $parent, $ici, ['lien' => 'mere']);
        app(OuvrirCompte::class)->executer($delegue, $ici);

        $this->interdit($delegue, AssocierParent::class, $parent, $ailleurs, ['lien' => 'mere']);
        $this->interdit($delegue, OuvrirCompte::class, $ailleurs);
        $this->interdit($delegue, OuvrirCompte::class, $parent);
        $this->interdit($delegue, DissocierParent::class, $association, 'Motif');
    }
}
