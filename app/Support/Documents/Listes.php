<?php

namespace App\Support\Documents;

use App\Enums\EtatSaisie;
use App\Enums\StatutExamen;
use App\Enums\StatutInscription;
use App\Models\Calcul;
use App\Models\ClasseAnnuelle;
use App\Models\Classement;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\ParticipationEpreuve;
use App\Models\Periode;
use App\Models\Rang;
use App\Models\Resultat;
use App\Models\ResultatMatiere;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Contenu des listes pédagogiques (F-DOC-003). Le droit de générer se vérifie dans les Actions ; ici, les lignes suivent la consultation (SEC-010). */
final class Listes
{
    public static function eleves(ClasseAnnuelle $classe): Tableau
    {
        $inscriptions = $classe->inscriptions()->with('eleve')->where('statut', StatutInscription::Validee)->get()->sortBy(self::ordre(...))->values();

        return new Tableau('Liste des élèves', self::entete($classe) + ['Effectif' => (string) $inscriptions->count()],
            ['N°', 'Matricule', 'Nom', 'Prénoms', 'Sexe', 'Date de naissance'],
            $inscriptions->map(fn (Inscription $i, int $n): array => [
                $n + 1, $i->eleve->matricule, $i->eleve->nom, $i->eleve->prenoms, $i->eleve->sexe?->libelle(), $i->eleve->date_naissance?->format('d/m/Y'),
            ])->all());
    }

    /**
     * Notes d'une classe pour un examen ou une période, dans une matière ou toutes. Un enseignant n'a que ses matières.
     *
     * @return ?Tableau null : aucune feuille de notes lisible par ce compte
     */
    public static function notes(User $lecteur, Examen|Periode $source, ClasseAnnuelle $classe, ?Matiere $matiere): ?Tableau
    {
        $feuilles = Autorisation::limiter(EpreuveClasse::query(), $lecteur, 'notes.consulter')
            ->with(['epreuve', 'examen', 'matiere'])
            ->where(['classe_annuelle_id' => $classe->id, 'active' => true])->whereRelation('epreuve', 'active', true)
            ->whereHas('examen', fn (Builder $q) => $q->whereIn('statut', [StatutExamen::Ouvert, StatutExamen::Clos])
                ->where($source instanceof Examen ? 'id' : 'periode_id', $source->id))
            ->when($matiere, fn (Builder $q) => $q->where('matiere_id', $matiere->id))
            ->get()->sortBy(fn (EpreuveClasse $f): array => [$f->matiere->libelle, $f->epreuve->date, $f->epreuve_id])->values();

        if ($feuilles->isEmpty()) {
            return null;
        }

        // Un document part de données validées (RB-DOC-001) : le reste est annoncé, pas montré.
        [$validees, $attente] = $feuilles->partition(fn (EpreuveClasse $f): bool => in_array($f->statut_saisie, [EtatSaisie::Validee, EtatSaisie::Verrouillee], true));
        $presences = ParticipationEpreuve::query()->whereIn('epreuve_classe_id', $validees->pluck('id'))->whereRelation('participation', 'statut', 'active')
            ->with(['note', 'participation.inscription.eleve'])->get()->groupBy('participation.inscription_id')
            ->sortBy(fn (Collection $siennes): string => self::ordre($siennes->first()->participation->inscription));
        $nom = fn (EpreuveClasse $f): string => ($matiere === null ? "{$f->matiere->libelle}, " : '')
            .($source instanceof Periode ? "{$f->examen->intitule}, " : '')."{$f->epreuve->libelle} /".Nombre::simple($f->epreuve->note_maximale);

        return new Tableau($matiere === null ? 'Notes de la classe' : "Notes de {$matiere->libelle}",
            self::entete($classe) + ($source instanceof Examen ? ['Examen' => $source->intitule] : ['Période' => $source->libelle]),
            ['Matricule', 'Élève', ...$validees->map($nom)],
            $presences->values()->map(function (Collection $siennes) use ($validees): array {
                $eleve = $siennes->first()->participation->inscription->eleve;
                $parFeuille = $siennes->keyBy('epreuve_classe_id');

                return [$eleve->matricule, "{$eleve->nom} {$eleve->prenoms}", ...$validees->map(fn (EpreuveClasse $f): string|Nombre|null => self::note($parFeuille->get($f->id)))];
            })->all(),
            $attente->isEmpty() ? [] : ['Notes pas encore validées, non affichées : '.$attente->map($nom)->implode(' ; ').'.']);
    }

    public static function classement(Classement $classement): Tableau
    {
        $classement->loadMissing(['anneeScolaire', 'classeAnnuelle', 'niveau', 'serie', 'matiere', 'examen', 'periode', 'parametresCalcul', 'rangs.resultat.inscription.eleve', 'rangs.resultat.calcul.classeAnnuelle']);
        $rangs = $classement->rangs->sortBy(fn (Rang $r): array => [$r->rang ?? PHP_INT_MAX, self::ordre($r->resultat->inscription)])->values();

        return new Tableau($classement->matiere === null ? 'Classement général' : "Classement en {$classement->matiere->libelle}", array_filter([
            'Année scolaire' => $classement->anneeScolaire->intitule,
            'Groupe' => $classement->classeAnnuelle?->libelle ?? trim("{$classement->niveau->libelle} {$classement->serie?->libelle}"),
            'Résultats' => $classement->examen?->intitule ?? $classement->periode?->libelle ?? 'Année entière',
            'Élèves classés' => (string) $classement->effectif,
        ]), ['Rang', 'Matricule', 'Élève', 'Classe', 'Moyenne'], $rangs->map(fn (Rang $r): array => [
            $r->rang ?? 'Non classé', $r->resultat->inscription->eleve->matricule, "{$r->resultat->inscription->eleve->nom} {$r->resultat->inscription->eleve->prenoms}",
            $r->resultat->calcul->classeAnnuelle->libelle, Nombre::officiel($r->valeur, $classement->parametresCalcul->nombre_decimales),
        ])->all());
    }

    /** Moyennes de toute la classe, par matière et générale. */
    public static function recapitulatif(Calcul $calcul): Tableau
    {
        $calcul->loadMissing(['classeAnnuelle.anneeScolaire', 'examen', 'periode', 'parametresCalcul', 'resultats.inscription.eleve', 'resultats.matieres.matiere']);
        $matieres = $calcul->resultats->flatMap->matieres->pluck('matiere')->unique('id')->sortBy('libelle')->values();
        $decimales = $calcul->parametresCalcul->nombre_decimales;

        return new Tableau('État récapitulatif', self::entete($calcul->classeAnnuelle) + [
            'Résultats' => $calcul->examen?->intitule ?? $calcul->periode?->libelle ?? 'Année entière',
            'Validés le' => $calcul->valide_le->format('d/m/Y')." (version {$calcul->version})",
        ], ['Matricule', 'Élève', ...$matieres->pluck('libelle'), 'Moyenne générale'],
            $calcul->resultats->sortBy(fn (Resultat $r): string => self::ordre($r->inscription))->values()->map(fn (Resultat $r): array => [
                $r->inscription->eleve->matricule, "{$r->inscription->eleve->nom} {$r->inscription->eleve->prenoms}",
                ...$matieres->map(fn (Matiere $m): ?Nombre => Nombre::officiel($r->matieres->first(fn (ResultatMatiere $l): bool => $l->matiere_id === $m->id)?->moyenne_officielle, $decimales)),
                Nombre::officiel($r->moyenne_officielle, $decimales) ?? $r->etat->libelle(),
            ])->all());
    }

    private static function note(?ParticipationEpreuve $presence): string|Nombre|null
    {
        return match (true) {
            $presence === null => null,
            $presence->note?->valeur !== null => Nombre::simple($presence->note->valeur),
            $presence->statut?->accepteUneNote() === false => $presence->statut->libelle(),
            default => 'Note manquante',
        };
    }

    /** @return array<string, string> */
    private static function entete(ClasseAnnuelle $classe): array
    {
        return ['Année scolaire' => $classe->anneeScolaire->intitule, 'Classe' => $classe->libelle];
    }

    private static function ordre(Inscription $inscription): string
    {
        return mb_strtolower("{$inscription->eleve->nom} {$inscription->eleve->prenoms}");
    }
}
