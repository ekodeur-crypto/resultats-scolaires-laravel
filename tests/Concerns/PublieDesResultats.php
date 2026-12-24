<?php

namespace Tests\Concerns;

use App\Actions\Publication\PublierResultats;
use App\Models\AnneeScolaire;
use App\Models\AssociationParentale;
use App\Models\ClasseAnnuelle;
use App\Models\Etablissement;
use App\Models\Examen;
use App\Models\Inscription;
use App\Models\Notification;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\Publication;
use App\Models\PublicationClasse;
use App\Models\User;
use App\Support\Publication\ResultatsPublies;
use Database\Seeders\NotificationsSeeder;

/** Ama (6e A) et Yao (6e B) ont un compte ; le parent d'Ama aussi. */
trait PublieDesResultats
{
    use PrepareUneDeliberation;

    private User $compteAma;

    private User $compteYao;

    private User $parentAma;

    private function preparerPublication(): void
    {
        $this->preparerProgression();
        $this->seed(NotificationsSeeder::class);
        Etablissement::factory()->create();
        $this->ama->eleve->update(['nom' => 'Mensah', 'prenoms' => 'Ama']);
        [$this->compteAma, $this->compteYao] = [$this->compteDe($this->ama), $this->compteDe($this->yao)];
        $this->parentAma = $this->parentDe($this->ama);
    }

    private function compteDe(Inscription $inscription): User
    {
        $compte = User::factory()->create()->assignRole('eleve');
        $inscription->eleve->update(['user_id' => $compte->id]);

        return $compte->fresh();
    }

    private function parentDe(Inscription $inscription): User
    {
        $compte = User::factory()->create()->assignRole('parent');
        AssociationParentale::factory()->create(['parent_id' => ParentEleve::factory()->create(['user_id' => $compte->id])->id, 'eleve_id' => $inscription->eleve_id, 'statut' => 'active']);

        return $compte->fresh();
    }

    /** Un examen clos pour les deux classes, trimestre validé. */
    private function trimestreValide(string $ama = '14', string $yao = '9'): Examen
    {
        [$examen, $maths, $francais] = $this->ouvert();

        foreach ([[$this->ama, $ama], [$this->yao, $yao]] as [$eleve, $note]) {
            $this->noter($maths, $eleve, $note);
            $this->noter($francais, $eleve, '11');
        }

        $this->clore($examen);
        $this->officialiser($this->periode);
        $this->officialiser($this->periode, $this->classeB);

        return $examen->fresh();
    }

    /** @param  array<string, mixed>  $options */
    private function publier(Examen|Periode|AnneeScolaire|null $source = null, ?ClasseAnnuelle $classe = null, array $options = []): Publication
    {
        return $this->fait(PublierResultats::class, $source ?? $this->periode, [($classe ?? $this->classeA)->id], $options);
    }

    private function classePubliee(Publication $publication): PublicationClasse
    {
        return $publication->classes()->sole();
    }

    /** @return list<?string> moyennes que ce compte peut lire, la plus récente d'abord */
    private function lues(User $compte): array
    {
        return ResultatsPublies::lister($compte->fresh())->map(fn ($r) => $r->contenu['moyenne'])->all();
    }

    /** @return list<string> événements reçus, dans l'ordre */
    private function recues(User $compte): array
    {
        return Notification::query()->where('destinataire_id', $compte->id)->orderBy('id')->get()->map(fn (Notification $n): string => $n->declencheur->value)->all();
    }
}
