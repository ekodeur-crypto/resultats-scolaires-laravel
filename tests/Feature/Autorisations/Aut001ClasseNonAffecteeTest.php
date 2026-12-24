<?php

namespace Tests\Feature\Autorisations;

use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Inscription;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Eleves\ParcoursEleve;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** AUT-001 : un enseignant ne consulte pas une classe qui ne lui est pas affectée (F-ENS-005, RB-ENS-002). */
class Aut001ClasseNonAffecteeTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_enseignant_n_atteint_que_ses_classes_et_leurs_eleves(): void
    {
        $this->connecter('proviseur');
        $annee = AnneeScolaire::factory()->courante()->create();
        [$sienne, $autre] = ClasseAnnuelle::factory(2)->create(['annee_scolaire_id' => $annee->id]);
        [$ici, $ailleurs] = array_map(fn (ClasseAnnuelle $c): Eleve => Inscription::factory()->validee()
            ->create(['classe_annuelle_id' => $c->id, 'annee_scolaire_id' => $annee->id])->eleve, [$sienne, $autre]);
        $compte = User::factory()->create()->assignRole('enseignant');
        $dossier = Enseignant::factory()->create(['user_id' => $compte->id]);
        Affectation::factory()->create(['enseignant_id' => $dossier->id, 'classe_annuelle_id' => $sienne->id]);
        Affectation::factory()->create(['classe_annuelle_id' => $autre->id]);

        // L'élève de sa classe était ailleurs l'an dernier : ce passé-là ne lui est pas ouvert.
        Inscription::factory()->validee()->create(['eleve_id' => $ici->id]);
        $compte = $compte->fresh();

        $this->assertTrue(Autorisation::peut($compte, 'eleves.consulter', $sienne));
        $this->assertFalse(Autorisation::peut($compte, 'eleves.consulter', $autre));
        $this->assertSame([$ici->id], Autorisation::limiter(Eleve::query(), $compte, 'eleves.consulter')->pluck('id')->all());
        $this->assertSame([$sienne->id], ParcoursEleve::pour($compte, $ici)->pluck('classe_annuelle_id')->all());
        $this->assertThrows(fn () => ParcoursEleve::pour($compte, $ailleurs), AuthorizationException::class);
        $this->assertSame([$dossier->id], Autorisation::limiter(Enseignant::query(), $compte, 'eleves.consulter')->pluck('id')->all());
    }
}
