<?php

namespace App\Actions\Resultats;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Calcul\Evaluation;
use App\Calcul\ExamenEvalue;
use App\Calcul\MatiereEvaluee;
use App\Calcul\Moyenne;
use App\Calcul\ReglesNotes;
use App\Calcul\ResultatEleve;
use App\Calcul\ResultatMatiere as MoyenneMatiere;
use App\Calcul\Tentative;
use App\Enums\EtatResultat;
use App\Enums\NatureExamen;
use App\Enums\PorteeCalcul;
use App\Enums\StatutCalcul;
use App\Models\AnneeScolaire;
use App\Models\Calcul;
use App\Models\ClasseAnnuelle;
use App\Models\Examen;
use App\Models\NoteRetenue;
use App\Models\ParametresCalcul;
use App\Models\Periode;
use App\Models\Resultat;
use App\Models\SourceResultat;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Resultats\DonneesAnnuelles;
use App\Support\Resultats\DonneesExamens;
use App\Support\Resultats\SourceCalcul;
use Brick\Math\BigRational;

/** Calcule les moyennes d'une classe. Chaque calcul est une nouvelle version (F-CAL-001 à 005, F-CAL-008, RB-CAL-001, RB-CAL-012, REC-015). */
final class CalculerResultats
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  ?string  $motif  obligatoire si des résultats sont déjà validés ; ils restent officiels jusqu'à la validation des nouveaux */
    public function executer(User $auteur, Examen|Periode|AnneeScolaire $source, ClasseAnnuelle $classe, ?string $motif = null): Calcul
    {
        Autorisation::exiger($auteur, 'resultats.calculer', $classe);
        $cible = SourceCalcul::de($source);

        return $this->dansAnnee($cible->anneeId, function () use ($auteur, $cible, $classe, $motif): Calcul {
            if ($classe->annee_scolaire_id !== $cible->anneeId) {
                $this->refuser('classe', 'Cette classe n’est pas de cette année.');
            }

            if ($cible->officiel($classe) !== null && blank($motif)) {
                $this->refuser('motif', 'Des résultats sont déjà validés : indiquez pourquoi les recalculer.');
            }

            $donnees = $cible->donnees($classe);

            if ($donnees->blocages() !== []) {
                $this->refuser('calcul', implode(' ', $donnees->blocages()));
            }

            $parametres = $this->parametres($cible);
            $version = (int) $cible->calculs($classe)->max('version') + 1;
            $cible->calculs($classe)->where('statut', StatutCalcul::Provisoire)->update(['statut' => StatutCalcul::Remplace]);

            $calcul = new Calcul([...$cible->cle(), 'classe_annuelle_id' => $classe->id, 'version' => $version, 'statut' => StatutCalcul::Provisoire]);
            $this->enregistrer($auteur, $calcul, [
                'parametres_calcul_id' => $parametres->id,
                'base_commune' => $donnees->baseCommune(),
                'empreinte' => $donnees->empreinte(),
                'motif' => $motif,
                'calcule_par_id' => $auteur->id,
                'calcule_le' => now(),
            ], $version === 1 ? 'resultats.calculer' : 'resultats.recalculer', $motif);

            $donnees instanceof DonneesAnnuelles
                ? $this->reunirPeriodes($calcul, $parametres, $donnees)
                : $this->calculerExamens($calcul, $parametres, $donnees);

            return $calcul;
        });
    }

    /** Un examen garde ses réglages ; une période ou une année prend ceux en vigueur (RB-CFG-002). */
    private function parametres(SourceCalcul $cible): ParametresCalcul
    {
        return ($cible->portee === PorteeCalcul::Examen
            ? Examen::query()->findOrFail($cible->examenId)->parametresCalcul
            : ParametresCalcul::query()->where('est_courante', true)->whereNotNull('validee_le')->first())
            ?? $this->refuser('parametres', 'Définissez d’abord les règles de calcul de l’établissement.');
    }

    private function calculerExamens(Calcul $calcul, ParametresCalcul $parametres, DonneesExamens $donnees): void
    {
        foreach ($donnees->dossiers as $inscription => $matieres) {
            $moyennes = ResultatEleve::calculer(array_map($this->matiere(...), $matieres), $parametres->methode_moyenne_matiere, $parametres->methode_moyenne_generale, $parametres->poidsNatures());
            $resultat = $this->resultat($calcul, $parametres, $inscription, $moyennes->moyenne, $moyennes->blocages() !== []);

            foreach ($matieres as $id => $matiere) {
                $moyenne = $moyennes->matieres[$id];
                $ligne = $resultat->matieres()->create([
                    'matiere_id' => $id, 'coefficient' => $matiere['coefficient'], ...$this->valeurs($parametres, $moyenne->moyenne, $moyenne->blocages !== []),
                    'moyenne_classe' => ($moyenne->parNature[NatureExamen::Classe->value] ?? null)?->toString(),
                    'moyenne_composition' => ($moyenne->parNature[NatureExamen::Composition->value] ?? null)?->toString(),
                ]);
                NoteRetenue::query()->insert($this->notes($ligne->id, $matiere, $moyenne));
            }
        }
    }

    /** @param  array{coefficient: string, examens: list<array<string, mixed>>}  $matiere */
    private function matiere(array $matiere): MatiereEvaluee
    {
        return new MatiereEvaluee($matiere['coefficient'], array_map(function (array $lot): ExamenEvalue {
            $examen = $lot['examen'];

            return new ExamenEvalue(
                new ReglesNotes($examen->base_commune, $examen->regle_absence_justifiee, $examen->regle_absence_injustifiee, $examen->regle_dispense, $examen->regle_non_evalue, $examen->regle_rattrapage),
                array_map(function (array $tentatives): Evaluation {
                    $lues = array_map(fn (array $t): Tentative => new Tentative($t['presence']?->statut, $t['presence']?->note?->valeur, $t['epreuve']->note_maximale), $tentatives);

                    return new Evaluation($lues[0], $tentatives[0]['epreuve']->poids, array_slice($lues, 1));
                }, $lot['epreuves']),
                $examen->coefficient,
                $examen->nature,
            );
        }, $matiere['examens']));
    }

    /**
     * Une ligne par tentative : la note d'origine, et si elle compte ou non.
     *
     * @param  array{coefficient: string, examens: list<array<string, mixed>>}  $matiere
     * @return list<array<string, mixed>>
     */
    private function notes(int $ligneId, array $matiere, MoyenneMatiere $moyenne): array
    {
        $lignes = [];

        foreach ($matiere['examens'] as $e => $lot) {
            foreach ($lot['epreuves'] as $i => $tentatives) {
                $retenue = $moyenne->retenues[$e][$i];

                foreach ($tentatives as $rang => $tentative) {
                    $choisie = $rang === $retenue->tentative;
                    $lignes[] = [
                        'resultat_matiere_id' => $ligneId,
                        'epreuve_id' => $tentative['epreuve']->id,
                        'statut' => $tentative['presence']?->statut?->value,
                        'valeur' => $tentative['presence']?->note?->valeur,
                        'note_maximale' => $tentative['epreuve']->note_maximale,
                        'poids' => $tentatives[0]['epreuve']->poids,
                        'coefficient_examen' => $lot['examen']->coefficient,
                        'retenue' => $choisie && $retenue->note !== null,
                        'note_convertie' => $choisie ? $retenue->note?->toString() : null,
                        'raison' => match (true) {
                            ! $choisie => 'Une autre tentative est retenue',
                            $retenue->blocage !== null => $retenue->blocage,
                            $retenue->note === null => 'Exclue du calcul',
                            default => null,
                        },
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }

        return $lignes;
    }

    /** Repart des moyennes exactes de chaque période, jamais des valeurs affichées (RB-CAL-008). */
    private function reunirPeriodes(Calcul $calcul, ParametresCalcul $parametres, DonneesAnnuelles $donnees): void
    {
        foreach ($donnees->dossiers as $inscription => $resultats) {
            [$generales, $matieres, $bloque] = [[], [], false];

            foreach ($donnees->periodes as $id => $periode) {
                $source = $resultats[$id] ?? null;
                $poids = $parametres->poidsPeriode($periode->numero);
                $bloque = $bloque || $source?->etat === EtatResultat::Bloque;

                if ($source?->moyenne_exacte !== null) {
                    $generales[] = [BigRational::of($source->moyenne_exacte), $poids];
                }

                foreach ($source?->matieres ?? [] as $ligne) {
                    $matieres[$ligne->matiere_id] ??= ['notes' => [], 'bloque' => false];
                    $matieres[$ligne->matiere_id]['coefficient'] = $ligne->coefficient;
                    $matieres[$ligne->matiere_id]['bloque'] = $matieres[$ligne->matiere_id]['bloque'] || $ligne->etat === EtatResultat::Bloque;

                    if ($ligne->moyenne_exacte !== null) {
                        $matieres[$ligne->matiere_id]['notes'][] = [BigRational::of($ligne->moyenne_exacte), $poids];
                    }
                }
            }

            $resultat = $this->resultat($calcul, $parametres, $inscription, $bloque ? null : Moyenne::ponderee($generales), $bloque, count($generales) < $donnees->periodes->count());

            foreach ($matieres as $id => $matiere) {
                $resultat->matieres()->create([
                    'matiere_id' => $id, 'coefficient' => $matiere['coefficient'],
                    ...$this->valeurs($parametres, $matiere['bloque'] ? null : Moyenne::ponderee($matiere['notes']), $matiere['bloque']),
                ]);
            }

            foreach ($resultats as $periodeId => $source) {
                SourceResultat::query()->create(['resultat_id' => $resultat->id, 'source_id' => $source->id, 'poids' => $parametres->poidsPeriode($donnees->periodes[$periodeId]->numero)]);
            }
        }
    }

    private function resultat(Calcul $calcul, ParametresCalcul $parametres, int $inscription, ?BigRational $moyenne, bool $bloque, bool $partiel = false): Resultat
    {
        return $calcul->resultats()->create(['inscription_id' => $inscription, 'partiel' => $partiel, ...$this->valeurs($parametres, $moyenne, $bloque)]);
    }

    /** @return array<string, mixed> */
    private function valeurs(ParametresCalcul $parametres, ?BigRational $moyenne, bool $bloque): array
    {
        return [
            'etat' => match (true) {
                $bloque => EtatResultat::Bloque,
                $moyenne === null => EtatResultat::SansNote,
                default => EtatResultat::Complet,
            },
            'moyenne_exacte' => $moyenne?->toString(),
            'moyenne_officielle' => $moyenne === null ? null : Moyenne::officielle($moyenne, $parametres->mode_presentation, $parametres->nombre_decimales),
        ];
    }
}
