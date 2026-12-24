<?php

namespace App\Support\Autorisation;

use App\Enums\StatutAssociation;
use App\Enums\StatutCalcul;
use App\Enums\StatutExamen;
use App\Enums\StatutInscription;
use App\Enums\StatutParticipation;
use App\Enums\TypePerimetre;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\AssociationParentale;
use App\Models\Calcul;
use App\Models\ClasseAnnuelle;
use App\Models\Classement;
use App\Models\Decision;
use App\Models\Deliberation;
use App\Models\DemandeCorrection;
use App\Models\Document;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Epreuve;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\ExamenClasse;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\ParentEleve;
use App\Models\ParticipationEpreuve;
use App\Models\Perimetre;
use App\Models\PublicationClasse;
use App\Models\Resultat;
use App\Models\ResultatMatiere;
use App\Models\ResultatPublie;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Données atteintes par une permission (MP-001 § 5). Un modèle non prévu ici n'est ouvert qu'à la portée
 * « établissement » : l'ajouter dans chaque méthode concernée quand son lot arrive.
 */
final class Portee
{
    /** @param  ?Closure(Builder): mixed  $filtre  null : tout l'établissement */
    private function __construct(private readonly ?Closure $filtre) {}

    public function totale(): bool
    {
        return $this->filtre === null;
    }

    public function appliquer(Builder $requete): void
    {
        ($this->filtre)($requete);
    }

    public static function etablissement(): self
    {
        return new self(null);
    }

    /** Enseignant : ses affectations en cours et les élèves inscrits dans ces classes (RB-ENS-001 à 006). */
    public static function affectations(User $compte): self
    {
        $affectations = fn (): Builder => Affectation::query()->actives()
            ->whereHas('enseignant', fn (Builder $q) => $q->where('user_id', $compte->id));

        $inscrits = fn (Builder $q) => $q->where('statut', StatutInscription::Validee)
            ->whereIn('classe_annuelle_id', $affectations()->select('classe_annuelle_id'));

        // Même classe et même matière qu'une de ses affectations.
        $enseigne = fn (Builder $q): Builder => $q->whereExists($affectations()
            ->whereColumn('affectations.classe_annuelle_id', $q->qualifyColumn('classe_annuelle_id'))
            ->whereColumn('affectations.matiere_id', $q->qualifyColumn('matiere_id')));

        return new self(fn (Builder $q) => match ($q->getModel()::class) {
            Affectation::class => $q->whereIn($q->qualifyColumn('id'), $affectations()->select('id')),
            ClasseAnnuelle::class => $q->whereIn($q->qualifyColumn('id'), $affectations()->select('classe_annuelle_id')),
            Inscription::class => $inscrits($q),
            Eleve::class => $q->whereHas('inscriptions', $inscrits),
            Enseignant::class => $q->where($q->qualifyColumn('user_id'), $compte->id),
            // Une année passée reste consultable, même quand l'affectation est finie (F-ANN-004, RB-ANN-007).
            // Les examens de ses classes, dans ses matières, une fois la configuration validée (MP-001 § 3.7).
            Examen::class => self::diffuses($q)->whereHas('matieres', fn (Builder $m) => $enseigne($m->where('active', true))),
            EpreuveClasse::class => $enseigne($q),
            // L'état des publications de ses classes, sans les résultats des autres matières.
            PublicationClasse::class => $q->whereIn($q->qualifyColumn('classe_annuelle_id'), $affectations()->select('classe_annuelle_id')),
            Epreuve::class => $q->whereHas('classes', $enseigne),
            ParticipationEpreuve::class => $q->whereHas('epreuveClasse', $enseigne),
            Note::class => $q->whereHas('presence.epreuveClasse', $enseigne),
            // Les moyennes validées de sa matière, dans ses classes (décision 0009).
            ResultatMatiere::class => $q->whereHas('resultat.calcul', fn (Builder $c) => $c->where('statut', StatutCalcul::Valide)
                ->whereExists($affectations()->whereColumn('affectations.classe_annuelle_id', 'calculs.classe_annuelle_id')
                    ->whereColumn('affectations.matiere_id', 'resultats_matieres.matiere_id'))),
            AnneeScolaire::class => $q->whereIn($q->qualifyColumn('id'), Affectation::query()
                ->whereHas('enseignant', fn (Builder $e) => $e->where('user_id', $compte->id))->select('annee_scolaire_id')),
            default => self::rien($q),
        });
    }

    /** Élève : lui seul. Ses notes, ses résultats et sa décision ne se lisent que dans ce qui est publié (RB-PUB-001, RB-ADM-006). */
    public static function personnelle(User $compte): self
    {
        return new self(fn (Builder $q) => match ($q->getModel()::class) {
            Eleve::class => $q->where($q->qualifyColumn('user_id'), $compte->id),
            Inscription::class => $q->whereHas('eleve', fn (Builder $e) => $e->where('user_id', $compte->id)),
            ResultatPublie::class => ResultatPublie::visibles($q)->whereHas('inscription.eleve', fn (Builder $e) => $e->where('user_id', $compte->id)),
            AnneeScolaire::class => $q->whereHas('inscriptions.eleve', fn (Builder $e) => $e->where('user_id', $compte->id)),
            Examen::class => self::diffuses($q)->whereHas('participations', fn (Builder $p) => $p->where('statut', StatutParticipation::Active)
                ->whereHas('inscription.eleve', fn (Builder $e) => $e->where('user_id', $compte->id))),
            default => self::rien($q),
        });
    }

    /** Parent : son dossier et ses enfants dont l'association est active (RB-PAR-001, RB-PAR-005). */
    public static function enfants(User $compte): self
    {
        $enfants = fn (): Builder => AssociationParentale::query()
            ->where('statut', StatutAssociation::Active)
            ->whereHas('parent', fn (Builder $q) => $q->where('user_id', $compte->id))
            ->select('eleve_id');

        return new self(fn (Builder $q) => match ($q->getModel()::class) {
            ParentEleve::class => $q->where($q->qualifyColumn('user_id'), $compte->id),
            Eleve::class => $q->whereIn($q->qualifyColumn('id'), $enfants()),
            Inscription::class => $q->whereIn($q->qualifyColumn('eleve_id'), $enfants()),
            ResultatPublie::class => ResultatPublie::visibles($q)->whereHas('inscription', fn (Builder $i) => $i->whereIn('eleve_id', $enfants())),
            AnneeScolaire::class => $q->whereHas('inscriptions', fn (Builder $i) => $i->whereIn('eleve_id', $enfants())),
            Examen::class => self::diffuses($q)->whereHas('participations', fn (Builder $p) => $p->where('statut', StatutParticipation::Active)
                ->whereHas('inscription', fn (Builder $i) => $i->whereIn('eleve_id', $enfants()))),
            default => self::rien($q),
        });
    }

    /**
     * Administrateur délégué : l'union de ses périmètres en cours. Sans périmètre, aucune donnée (MP-001 § 4.3).
     *
     * @param  Collection<int, Perimetre>  $perimetres
     */
    public static function perimetres(Collection $perimetres): self
    {
        return new self(function (Builder $q) use ($perimetres): void {
            $q->whereRaw('1 = 0');

            foreach ($perimetres as $perimetre) {
                $q->orWhere(fn (Builder $sous) => self::selon($sous, $perimetre));
            }
        });
    }

    private static function selon(Builder $q, Perimetre $p): Builder
    {
        $parClasse = fn (Builder $c) => self::selon($c, $p);

        return match ($q->getModel()::class) {
            ClasseAnnuelle::class => match ($p->type) {
                TypePerimetre::Annee => $q->where('annee_scolaire_id', $p->annee_scolaire_id),
                TypePerimetre::Niveau => $q->where('niveau_id', $p->niveau_id),
                TypePerimetre::Serie => $q->where('serie_id', $p->serie_id),
                TypePerimetre::Classe => $q->whereKey($p->classe_annuelle_id),
                default => self::rien($q),
            },
            Affectation::class => match ($p->type) {
                TypePerimetre::Annee => $q->where('annee_scolaire_id', $p->annee_scolaire_id),
                TypePerimetre::Matiere => $q->where('matiere_id', $p->matiere_id),
                default => $q->whereHas('classeAnnuelle', $parClasse),
            },
            Inscription::class => match ($p->type) {
                TypePerimetre::Annee => $q->where('annee_scolaire_id', $p->annee_scolaire_id),
                TypePerimetre::Eleve => $q->where('eleve_id', $p->eleve_id),
                default => $q->whereHas('classeAnnuelle', $parClasse),
            },
            Eleve::class => $p->type === TypePerimetre::Eleve
                ? $q->whereKey($p->eleve_id)
                : $q->whereHas('inscriptions', $parClasse),
            ParentEleve::class => $q->whereHas('enfants', $parClasse),
            Enseignant::class => $q->whereHas('affectations', $parClasse),
            Examen::class => match ($p->type) {
                TypePerimetre::Annee => $q->where('annee_scolaire_id', $p->annee_scolaire_id),
                TypePerimetre::Examen => $q->whereKey($p->examen_id),
                TypePerimetre::Matiere => $q->whereHas('matieres', fn (Builder $m) => $m->where(['matiere_id' => $p->matiere_id, 'active' => true])),
                TypePerimetre::Eleve => $q->whereHas('participations.inscription', $parClasse),
                default => $q->whereHas('classes', fn (Builder $c) => self::selon($c->where('active', true), $p)),
            },
            ExamenClasse::class => match ($p->type) {
                TypePerimetre::Annee => $q->where('annee_scolaire_id', $p->annee_scolaire_id),
                TypePerimetre::Examen => $q->where('examen_id', $p->examen_id),
                default => $q->whereHas('classeAnnuelle', $parClasse),
            },
            EpreuveClasse::class => match ($p->type) {
                TypePerimetre::Examen => $q->where('examen_id', $p->examen_id),
                TypePerimetre::Matiere => $q->where('matiere_id', $p->matiere_id),
                default => $q->whereHas('classeAnnuelle', $parClasse),
            },
            Epreuve::class => $q->whereHas('classes', $parClasse),
            ParticipationEpreuve::class => $p->type === TypePerimetre::Eleve
                ? $q->whereHas('participation.inscription', $parClasse)
                : $q->whereHas('epreuveClasse', $parClasse),
            Note::class => $q->whereHas('presence', $parClasse),
            Calcul::class, Deliberation::class => $q->whereHas('classeAnnuelle', $parClasse),
            Decision::class => $p->type === TypePerimetre::Eleve
                ? $q->whereHas('inscription', $parClasse)
                : $q->whereHas('deliberation', $parClasse),
            Resultat::class => $p->type === TypePerimetre::Eleve
                ? $q->whereHas('inscription', $parClasse)
                : $q->whereHas('calcul', $parClasse),
            Document::class => $q->whereHas('resultat', $parClasse),
            PublicationClasse::class => $q->whereHas('classeAnnuelle', $parClasse),
            ResultatPublie::class => $p->type === TypePerimetre::Eleve
                ? $q->whereHas('inscription', $parClasse)
                : $q->whereHas('publicationClasse', $parClasse),
            DemandeCorrection::class => $q->whereHas('presence', $parClasse),
            ResultatMatiere::class => $p->type === TypePerimetre::Matiere
                ? $q->where('matiere_id', $p->matiere_id)
                : $q->whereHas('resultat', $parClasse),
            Classement::class => match ($p->type) {
                TypePerimetre::Annee => $q->where('annee_scolaire_id', $p->annee_scolaire_id),
                TypePerimetre::Niveau => $q->where('niveau_id', $p->niveau_id),
                TypePerimetre::Matiere => $q->where('matiere_id', $p->matiere_id),
                default => $q->whereHas('classeAnnuelle', $parClasse),
            },
            AnneeScolaire::class => match ($p->type) {
                TypePerimetre::Annee => $q->whereKey($p->annee_scolaire_id),
                TypePerimetre::Eleve => $q->whereHas('inscriptions', $parClasse),
                TypePerimetre::Matiere => $q->whereHas('matieresEnseignees', fn (Builder $m) => $m->where('matiere_id', $p->matiere_id)),
                default => $q->whereHas('classesAnnuelles', $parClasse),
            },
            default => self::rien($q),
        };
    }

    /** Un brouillon ou un examen annulé reste dans l'administration. */
    private static function diffuses(Builder $q): Builder
    {
        return $q->whereIn($q->qualifyColumn('statut'), [StatutExamen::Valide, StatutExamen::Ouvert, StatutExamen::Clos]);
    }

    private static function rien(Builder $q): Builder
    {
        return $q->whereRaw('1 = 0');
    }
}
