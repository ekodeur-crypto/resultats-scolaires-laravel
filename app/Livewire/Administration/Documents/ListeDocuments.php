<?php

namespace App\Livewire\Administration\Documents;

use App\Actions\Documents\GenererBulletins;
use App\Actions\Documents\GenererReleves;
use App\Actions\Documents\TelechargerBulletins;
use App\Actions\Documents\TelechargerReleves;
use App\Enums\TypeDocument;
use App\Livewire\Concerns\SourceDeResultats;
use App\Models\Document;
use App\Models\Examen;
use App\Models\Periode;
use App\Support\Autorisation\Autorisation;
use App\Support\Documents\Fichier;
use App\Support\Resultats\SourceCalcul;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Bulletins et relevés produits à partir de résultats validés (F-DOC-001, F-DOC-002, F-DOC-005). */
#[Title('Documents')]
class ListeDocuments extends Component
{
    use SourceDeResultats;

    public string $onglet = 'bulletins';

    public string $classe = '';

    public function updatedOnglet(): void
    {
        if (! in_array($this->onglet, ['bulletins', 'releves'], true)) {
            $this->onglet = 'bulletins';
        }
    }

    public function generer(GenererBulletins $bulletins, GenererReleves $releves): void
    {
        $this->authorize($this->onglet === 'releves' ? 'documents.generer_releves' : 'documents.generer_bulletins');
        $source = $this->sourceChoisie();
        $classe = $this->classesPermises('documents.consulter_bulletins')->find((int) $this->classe);

        if ($source === null || $classe === null) {
            $this->signalerErreur('Choisissez la période et la classe.');

            return;
        }

        $nombre = 0;
        $this->executerOperation(function () use ($bulletins, $releves, $source, $classe, &$nombre): void {
            if ($this->onglet === 'releves' && ! $source instanceof Examen) {
                $nombre = $releves->executer(auth()->user(), $source, $classe)->count();
            } elseif ($this->onglet === 'bulletins' && $source instanceof Periode) {
                $nombre = $bulletins->executer(auth()->user(), $source, $classe)->count();
            } else {
                $this->signalerErreur('Un bulletin porte sur un trimestre ; un relevé sur un trimestre ou l’année.');
            }
        });
        session()->flash('statut', "Documents à jour : {$nombre}.");
    }

    public function telecharger(int $id, TelechargerBulletins $bulletins, TelechargerReleves $releves): ?StreamedResponse
    {
        return $this->fichier([$id], $bulletins, $releves);
    }

    public function telechargerTout(TelechargerBulletins $bulletins, TelechargerReleves $releves): ?StreamedResponse
    {
        return $this->fichier($this->documents()->pluck('id')->take(30)->all(), $bulletins, $releves);
    }

    public function render(): View
    {
        return view('livewire.administration.documents.liste-documents', [
            'annee' => $this->anneeDeTravail(),
            'sources' => array_filter($this->sources(), fn (string $cle): bool => ! str_starts_with($cle, 'examen:')
                && ($this->onglet === 'releves' || str_starts_with($cle, 'periode:')), ARRAY_FILTER_USE_KEY),
            'classes' => $this->classesPermises('documents.consulter_bulletins')->pluck('libelle', 'id')->all(),
            'documents' => $this->documents(),
            'sansIdentite' => $this->sansIdentite(),
        ]);
    }

    /** @param  list<int>  $ids */
    private function fichier(array $ids, TelechargerBulletins $bulletins, TelechargerReleves $releves): ?StreamedResponse
    {
        $this->authorize($this->onglet === 'releves' ? 'documents.generer_releves' : 'documents.generer_bulletins');
        $fichier = null;
        $this->executerOperation(function () use ($ids, $bulletins, $releves, &$fichier): void {
            $fichier = ($this->onglet === 'releves' ? $releves : $bulletins)->executer(auth()->user(), $ids);
        });

        /** @var Fichier $fichier */
        return response()->streamDownload(function () use ($fichier): void {
            echo $fichier->contenu;
        }, $fichier->nom, ['Content-Type' => $fichier->format->mime()]);
    }

    /** @return Collection<int, Document> la dernière version par élève, pour la période et la classe choisies */
    private function documents(): Collection
    {
        $source = $this->sourceChoisie();
        $permission = $this->onglet === 'releves' ? 'documents.generer_releves' : 'documents.generer_bulletins';

        if ($source === null || $this->classe === '') {
            return collect();
        }

        $calculs = SourceCalcul::de($source)->cle();

        return Autorisation::limiter(Document::query(), auth()->user(), $permission)
            ->where('type', $this->onglet === 'releves' ? TypeDocument::Releve : TypeDocument::Bulletin)
            ->whereHas('resultat.calcul', fn ($q) => $q->where($calculs)->where('classe_annuelle_id', (int) $this->classe))
            ->with('inscription.eleve')->orderByDesc('version')->get()->unique('inscription_id')
            ->sortBy(fn (Document $d): string => $d->inscription->eleve->nomComplet())->values();
    }
}
