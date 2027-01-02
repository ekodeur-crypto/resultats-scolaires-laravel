<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Livewire\WithPagination;

/**
 * Les liens ne transportent qu'une référence opaque et la position sur la page.
 * On relit les résultats dans le périmètre actuel, jamais depuis la session (SEC-003).
 */
trait RetourListe
{
    use WithPagination;

    private string $referenceListe = '';

    private ?string $focusRetour = null;

    /** @var array{position: int, id: int, page: int}|null */
    private ?array $ligneRetour = null;

    private function cleRetours(): string
    {
        return 'retours.'.auth()->id().'.'.class_basename($this);
    }

    public function mountRetourListe(): void
    {
        $reference = request()->query('retour');
        if (! is_string($reference) || ! preg_match('/^([a-zA-Z0-9]{20})-(\d{1,2})$/D', $reference, $parts)) {
            return;
        }

        $contexte = session($this->cleRetours().'.'.$parts[1]);
        $position = (int) $parts[2];
        if (! isset($contexte['ids'][$position]) || $this->onglet !== $contexte['onglet'] || ! isset($this->onglets()[$this->onglet])) {
            return;
        }

        $this->fill($contexte['filtres']);
        $this->setPage($contexte['page']);
        $this->ligneRetour = ['position' => $position, 'id' => $contexte['ids'][$position], 'page' => $contexte['page']];
    }

    private function paginerListe(Builder $requete, string $prefixe): LengthAwarePaginator
    {
        $page = $requete->paginate(20);
        if ($page->currentPage() > $page->lastPage()) {
            $this->setPage($page->lastPage());
            $page = $requete->paginate(20);
        }

        $ids = $page->getCollection()->pluck('id')->all();
        if ($this->ligneRetour !== null) {
            $position = $page->currentPage() < $this->ligneRetour['page'] ? count($ids) - 1 : $this->ligneRetour['position'];
            $id = in_array($this->ligneRetour['id'], $ids, true)
                ? $this->ligneRetour['id']
                : ($ids[min($position, count($ids) - 1)] ?? null);
            $this->focusRetour = $id === null ? 'recherche-'.$prefixe : $prefixe.'-'.$id;
        }

        if ($ids !== []) {
            // Historique borné : deux onglets ou deux recherches ne s'écrasent pas.
            $this->referenceListe = Str::random(20);
            $retours = session($this->cleRetours(), []);
            $retours[$this->referenceListe] = [
                'onglet' => $this->onglet,
                'filtres' => $this->only(self::FILTRES),
                'page' => $page->currentPage(),
                'ids' => $ids,
            ];
            session()->put($this->cleRetours(), array_slice($retours, -8, preserve_keys: true));
        }

        return $page;
    }

    public function updatedRetourListe(string $propriete): void
    {
        if (in_array($propriete, self::FILTRES, true)) {
            $this->resetPage();
        }
    }
}
