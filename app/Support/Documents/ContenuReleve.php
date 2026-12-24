<?php

namespace App\Support\Documents;

use App\Enums\PerimetreClassement;
use App\Enums\PorteeCalcul;
use App\Enums\TypeDocument;
use App\Models\Calcul;
use App\Models\Classement;
use App\Models\ModeleDocument;
use App\Models\NoteRetenue;
use App\Models\Rang;
use App\Models\Resultat;
use App\Models\ResultatMatiere;
use App\Models\SourceResultat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Contenu figé des relevés d'une classe, tel qu'il s'imprime (F-DOC-002, RB-DOC-001 à 003). Tout vient d'une seule version de calcul. */
final readonly class ContenuReleve
{
    /** @var array<string, ?string> */
    private array $etablissement;

    private ?Classement $classement;

    private int $decimales;

    private ?ModeleDocument $modele;

    public function __construct(private Calcul $calcul)
    {
        $calcul->loadMissing(['anneeScolaire', 'classeAnnuelle', 'periode', 'parametresCalcul']);
        $this->etablissement = Identite::lire();
        $this->modele = ModeleDocument::query()->where(['type' => TypeDocument::Releve, 'actif' => true])->orderByDesc('version')->first();
        $this->decimales = $calcul->parametresCalcul->nombre_decimales;
        // Un rang calculé sur une autre version des résultats n'a pas sa place ici (RB-DOC-002).
        $this->classement = Classement::query()->where('perimetre', PerimetreClassement::Classe)->whereNull('matiere_id')
            ->whereHas('rangs.resultat', fn (Builder $q) => $q->where('calcul_id', $calcul->id))->orderByDesc('version')->first();
    }

    /** Classement dont viennent les rangs de ces relevés. */
    public function classement(): ?Classement
    {
        return $this->classement;
    }

    /** @return list<string> relations à charger sur les résultats */
    public static function relations(): array
    {
        return ['inscription.eleve', 'matieres.matiere', 'matieres.notes.epreuve.examen', 'sources.source.calcul.periode', 'sources.source.matieres'];
    }

    /** @return array<string, mixed> */
    public function pour(Resultat $resultat): array
    {
        $eleve = $resultat->inscription->eleve;
        $periodes = $resultat->sources->sortBy('source.calcul.periode.numero')->values();
        $rang = $this->classement === null ? null : Rang::query()->where(['classement_id' => $this->classement->id, 'resultat_id' => $resultat->id])->value('rang');

        return [
            // Version de la mise en page : une nouvelle présentation prend un nouveau numéro, les anciens relevés gardent la leur.
            'modele' => 1,
            'intitule' => $this->modele->intitule ?? TypeDocument::Releve->libelle(),
            'signataire' => ['fonction' => $this->modele?->signataire_fonction, 'nom' => $this->modele?->signataire_nom],
            'mentions' => $this->modele?->mentions,
            'etablissement' => $this->etablissement,
            'eleve' => [
                'nom' => $eleve->nom, 'prenoms' => $eleve->prenoms, 'matricule' => $eleve->matricule,
                'date_naissance' => $eleve->date_naissance?->format('d/m/Y'), 'lieu_naissance' => $eleve->lieu_naissance,
            ],
            'annee' => $this->calcul->anneeScolaire->intitule,
            'periode' => $this->calcul->portee === PorteeCalcul::Annee ? null : $this->calcul->periode?->libelle,
            'classe' => $this->calcul->classeAnnuelle->libelle,
            'base' => (string) Nombre::simple($this->calcul->base_commune),
            'periodes' => $periodes->map(fn (SourceResultat $s): array => [
                'libelle' => $s->source->calcul->periode->libelle, 'moyenne' => $this->officiel($s->source->moyenne_officielle),
            ])->all(),
            'matieres' => $resultat->matieres->sortBy('matiere.libelle')->values()->map(fn (ResultatMatiere $m): array => [
                'libelle' => $m->matiere->libelle,
                'coefficient' => (string) Nombre::simple($m->coefficient),
                'notes' => $this->notes($m->notes),
                'periodes' => $periodes->map(fn (SourceResultat $s): ?string => $this->officiel($s->source->matieres->firstWhere('matiere_id', $m->matiere_id)?->moyenne_officielle))->all(),
                'moyenne' => $this->officiel($m->moyenne_officielle),
            ])->all(),
            'moyenne' => $this->officiel($resultat->moyenne_officielle),
            'rang' => $rang,
            'effectif' => $rang === null ? null : $this->classement->effectif,
            'annee_incomplete' => $resultat->partiel,
        ];
    }

    /**
     * @param  Collection<int, NoteRetenue>  $notes
     * @return list<array{libelle: string, note: string, compte: bool}>
     */
    private function notes(Collection $notes): array
    {
        return $notes->sortBy(fn (NoteRetenue $n): array => [$n->epreuve->date, $n->epreuve_id])->values()->map(fn (NoteRetenue $n): array => [
            'libelle' => "{$n->epreuve->examen->intitule}, {$n->epreuve->libelle}",
            'note' => $n->valeur === null ? ($n->statut?->accepteUneNote() === false ? $n->statut->libelle() : 'Note manquante') : Nombre::simple($n->valeur).'/'.Nombre::simple($n->note_maximale),
            'compte' => $n->retenue,
        ])->all();
    }

    private function officiel(?string $valeur): ?string
    {
        return $valeur === null ? null : (string) Nombre::officiel($valeur, $this->decimales);
    }
}
