<?php

namespace App\Support\Publication;

use App\Models\Appreciation;
use App\Models\Classement;
use App\Models\Decision;
use App\Models\Publication;
use App\Models\Resultat;
use App\Support\Documents\ContenuReleve;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/** Ce que la famille lira : le résultat, plus les appréciations et la décision telles qu'elles sont au moment de publier. */
final readonly class ContenuPublie
{
    /** Ce qui compte comme un résultat modifié (décision 0015, U5). */
    private const RESULTAT = ['matieres', 'periodes', 'moyenne', 'rang'];

    private ContenuReleve $releves;

    /** @var Collection<int, Collection<int, Appreciation>> */
    private Collection $appreciations;

    /** @var Collection<int, Decision> */
    private Collection $decisions;

    public function __construct(private Publication $publication, private ControlePublication $controle)
    {
        $eleves = $controle->resultats->pluck('inscription_id');
        $this->releves = new ContenuReleve($controle->calcul);
        $this->appreciations = $publication->periode_id === null ? collect() : Appreciation::query()->with('matiere')
            ->where('periode_id', $publication->periode_id)->whereIn('inscription_id', $eleves)->get()->groupBy('inscription_id');
        $this->decisions = ! $publication->avec_decision ? collect() : Decision::query()->with(['choix', 'niveauVise', 'serieVisee'])
            ->whereIn('inscription_id', $eleves)->get()->keyBy('inscription_id');
    }

    public function classement(): ?Classement
    {
        return $this->publication->avec_rang ? $this->releves->classement() : null;
    }

    /** @return array<string, mixed> */
    public function pour(Resultat $resultat): array
    {
        $contenu = Arr::except($this->releves->pour($resultat), ['modele', 'etablissement', 'intitule', 'signataire', 'mentions']);
        $appreciations = $this->appreciations->get($resultat->inscription_id, collect());
        $decision = $this->decisions->get($resultat->inscription_id);

        return [
            ...$contenu,
            ...($this->publication->avec_rang ? [] : ['rang' => null, 'effectif' => null]),
            'source' => $this->publication->intitule(),
            'version' => $this->controle->calcul->version,
            'appreciation' => $appreciations->firstWhere('matiere_id', null)?->texte,
            'appreciations' => $appreciations->whereNotNull('matiere_id')->sortBy('matiere.libelle')->pluck('texte', 'matiere.libelle')->all(),
            'decision' => $decision === null ? null : [
                'libelle' => $decision->choix->libelle, 'niveau' => $decision->niveauVise?->libelle, 'serie' => $decision->serieVisee?->libelle,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $ancien
     * @param  array<string, mixed>  $nouveau
     */
    public static function resultatChange(array $ancien, array $nouveau): bool
    {
        return Arr::only($ancien, self::RESULTAT) != Arr::only($nouveau, self::RESULTAT);
    }
}
