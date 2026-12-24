<?php

namespace Tests\Feature\Recette;

use App\Actions\Examens\EnregistrerEpreuve;
use App\Actions\Examens\EnregistrerSession;
use App\Actions\Examens\ValiderConfiguration;
use App\Models\Bareme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PrepareUnExamen;
use Tests\TestCase;

/** REC-011 : sessions et épreuves indépendantes (F-EXA-003, RB-EXA-005). */
class Rec011ExamenMultisessionsTest extends TestCase
{
    use PrepareUnExamen, RefreshDatabase;

    public function test_chaque_epreuve_garde_ses_propres_informations(): void
    {
        $this->preparerEcole();
        $examen = $this->creer();
        $lundi = $this->fait(EnregistrerSession::class, $examen, ['libelle' => 'Lundi matin', 'date' => '2026-12-07', 'heure_debut' => '08:00', 'heure_fin' => '12:00']);
        $mardi = $this->fait(EnregistrerSession::class, $examen, ['libelle' => 'Mardi matin', 'date' => '2026-12-08']);
        $sur10 = Bareme::factory()->create(['note_minimale' => '0', 'note_maximale' => '10']);

        $maths = $this->epreuve($examen, $this->maths, ['date' => null, 'session_examen_id' => $lundi->id]);
        $redaction = $this->epreuve($examen, $this->francais, ['date' => null, 'session_examen_id' => $lundi->id, 'libelle' => 'Rédaction', 'poids' => '2']);
        $oral = $this->epreuve($examen, $this->francais, ['date' => '2026-12-08', 'session_examen_id' => $mardi->id, 'libelle' => 'Oral', 'nature' => 'oral', 'bareme_id' => $sur10->id, 'classes' => [$this->classeA->id]]);

        $this->fait(EnregistrerEpreuve::class, $examen, ['bareme_id' => $sur10->id, 'duree_minutes' => 45], $redaction);
        $this->fait(EnregistrerSession::class, $examen, ['libelle' => 'Mercredi', 'date' => '2026-12-09'], $mardi);

        $this->assertSame(['2026-12-07', '20.00', '1.00', null], [$maths->fresh()->date->toDateString(), $maths->fresh()->note_maximale, $maths->fresh()->poids, $maths->fresh()->duree_minutes]);
        $this->assertSame(['2026-12-07', '10.00', '2.00', 45], [$redaction->fresh()->date->toDateString(), $redaction->fresh()->note_maximale, $redaction->fresh()->poids, $redaction->fresh()->duree_minutes]);
        $this->assertSame(['2026-12-09', '10.00', '1.00'], [$oral->fresh()->date->toDateString(), $oral->fresh()->note_maximale, $oral->fresh()->poids]);
        $this->assertSame([2, 2, 1], [$maths->classes()->count(), $redaction->classes()->count(), $oral->classes()->count()]);
        $this->fait(ValiderConfiguration::class, $examen);
    }
}
