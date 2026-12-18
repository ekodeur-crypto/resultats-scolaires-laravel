<?php

namespace App\Support;

use App\Enums\EtatAffectation;
use App\Enums\EtatAnnee;
use App\Enums\EtatEleve;
use App\Enums\EtatInscription;
use App\Enums\EtatPromotion;
use App\Enums\NiveauControle;

/**
 * DONNÉES DE MAQUETTE du pilotage de l'établissement : élèves, parents, inscriptions, enseignants,
 * organisation, années scolaires (maquettes Élèves à Clôture de l'année) — à supprimer avec les vrais
 * modèles (lots 2 à 4). Numéros de téléphone et dates sont fictifs.
 */
final class DonneesDemoEtablissement
{
    /** @return list<array<string, mixed>> */
    public static function eleves(): array
    {
        return [
            ['slug' => 'agbeko-kofi', 'nom' => 'Agbeko Kofi', 'matricule' => '2026-0412', 'classe' => '6e A', 'sexe' => 'Masculin', 'etat' => EtatEleve::Inscrit, 'naissance' => '2014-03-14'],
            ['slug' => 'amoussou-esi', 'nom' => 'Amoussou Esi', 'matricule' => '2026-0188', 'classe' => '6e A', 'sexe' => 'Féminin', 'etat' => EtatEleve::Inscrit, 'naissance' => '2014-06-02'],
            ['slug' => 'kpogo-selom', 'nom' => 'Kpogo Selom', 'matricule' => '2026-0231', 'classe' => '6e A', 'sexe' => 'Masculin', 'etat' => EtatEleve::Inscrit, 'naissance' => '2014-01-21'],
            ['slug' => 'tevi-akouvi', 'nom' => 'Tevi Akouvi', 'matricule' => '2026-0305', 'classe' => '6e B', 'sexe' => 'Féminin', 'etat' => EtatEleve::Inscrit, 'naissance' => '2014-09-11'],
            ['slug' => 'mawuena-dzifa', 'nom' => 'Mawuena Dzifa', 'matricule' => '2026-0276', 'classe' => '5e A', 'sexe' => 'Féminin', 'etat' => EtatEleve::Inscrit, 'naissance' => '2013-04-30'],
            ['slug' => 'dogbe-yawo', 'nom' => 'Dogbe Yawo', 'matricule' => '2026-0119', 'classe' => '5e B', 'sexe' => 'Masculin', 'etat' => EtatEleve::Inscrit, 'naissance' => '2013-12-08'],
            ['slug' => 'folly-edoh', 'nom' => 'Folly Edoh', 'matricule' => '2026-0390', 'classe' => '4e A', 'sexe' => 'Masculin', 'etat' => EtatEleve::DossierIncomplet, 'naissance' => '2012-07-19'],
            ['slug' => 'quashie-ama', 'nom' => 'Quashie Ama', 'matricule' => '2026-0344', 'classe' => '3e A', 'sexe' => 'Féminin', 'etat' => EtatEleve::Inscrit, 'naissance' => '2011-10-05'],
        ];
    }

    /** @return array<string, mixed>|null */
    public static function eleve(string $slug): ?array
    {
        return collect(self::eleves())->firstWhere('slug', $slug);
    }

    /** Élève déjà enregistré avec le même nom complet et la même date de naissance (contrôle anti-doublon). */
    public static function doublon(string $nomComplet, string $naissance): ?array
    {
        $cle = mb_strtolower(trim(preg_replace('/\s+/', ' ', $nomComplet)));

        return collect(self::eleves())->first(
            fn (array $e): bool => mb_strtolower($e['nom']) === $cle && $e['naissance'] === $naissance,
        );
    }

    /**
     * Dossier complet. Seul Agbeko Kofi a un dossier détaillé dans la maquette : les autres affichent « — ».
     *
     * @return array{eleve: array<string, mixed>, lieu: string, naissance: string, entree: string, parents: list<array{nom: string, lien: string, contact: string}>, parcours: list<array{annee: string, classe: string, decision: string}>}|null
     */
    public static function dossier(string $slug): ?array
    {
        $eleve = self::eleve($slug);
        if ($eleve === null) {
            return null;
        }

        $detaille = $slug === 'agbeko-kofi';

        return [
            'eleve' => $eleve,
            'lieu' => $detaille ? 'Lomé' : '—',
            'naissance' => $detaille ? '14/03/2014' : '—',
            'entree' => $detaille ? '2026-2027' : '—',
            'parents' => $detaille ? [
                ['nom' => 'Agbeko Mensah', 'lien' => 'Père', 'contact' => '+228 90 00 00 00'],
                ['nom' => 'Agbeko Abla', 'lien' => 'Mère', 'contact' => '+228 91 00 00 00'],
            ] : [],
            'parcours' => $detaille ? [
                ['annee' => '2026-2027', 'classe' => '6e A', 'decision' => 'En cours'],
                ['annee' => '2025-2026', 'classe' => 'CM2', 'decision' => 'Admis'],
            ] : [],
        ];
    }

    /** @return list<array{slug: string, nom: string, enfants: string, nombre: int, contact: string}> */
    public static function parents(): array
    {
        return [
            ['slug' => 'agbeko-mensah', 'nom' => 'Agbeko Mensah', 'enfants' => 'Agbeko Kofi, Agbeko Ama', 'nombre' => 2, 'contact' => '+228 90 00 00 00'],
            ['slug' => 'dogbe-kossi', 'nom' => 'Dogbe Kossi', 'enfants' => 'Dogbe Yawo', 'nombre' => 1, 'contact' => '+228 92 00 00 00'],
            ['slug' => 'tevi-afi', 'nom' => 'Tevi Afi', 'enfants' => 'Tevi Akouvi', 'nombre' => 1, 'contact' => '+228 93 00 00 00'],
        ];
    }

    /** @return array<string, mixed>|null */
    public static function parent(string $slug): ?array
    {
        return collect(self::parents())->firstWhere('slug', $slug);
    }

    /**
     * Enfants associés d'un parent : identifiant d'élève et lien. « Agbeko Ama » (5e B) n'est pas dans la
     * liste des élèves de la maquette : elle est décrite ici.
     *
     * @return list<array{eleve: string, lien: string}>
     */
    public static function associes(string $parentSlug): array
    {
        return match ($parentSlug) {
            'agbeko-mensah' => [['eleve' => 'agbeko-kofi', 'lien' => 'pere'], ['eleve' => 'agbeko-ama', 'lien' => 'pere']],
            'dogbe-kossi' => [['eleve' => 'dogbe-yawo', 'lien' => 'pere']],
            'tevi-afi' => [['eleve' => 'tevi-akouvi', 'lien' => 'mere']],
            default => [],
        };
    }

    /** Élèves que l'on peut associer à un parent (liste des élèves + Agbeko Ama de la maquette). @return array<string, array{nom: string, matricule: string, classe: string}> */
    public static function elevesAssociables(): array
    {
        $liste = ['agbeko-ama' => ['nom' => 'Agbeko Ama', 'matricule' => '2026-0413', 'classe' => '5e B']];
        foreach (self::eleves() as $e) {
            $liste[$e['slug']] = ['nom' => $e['nom'], 'matricule' => $e['matricule'], 'classe' => $e['classe']];
        }

        return $liste;
    }

    /** @return array<string, string> */
    public static function liens(): array
    {
        return ['pere' => 'Père', 'mere' => 'Mère', 'tuteur' => 'Tuteur'];
    }

    /** @return list<array{candidat: string, classe: string, recu: string, etat: EtatInscription}> */
    public static function inscriptions(): array
    {
        return [
            ['candidat' => 'Gbadamassi Yao', 'classe' => '6e B', 'recu' => '10 déc. 2026', 'etat' => EtatInscription::EnAttente],
            ['candidat' => 'Houngbo Mawuli', 'classe' => '5e A', 'recu' => '09 déc. 2026', 'etat' => EtatInscription::PiecesManquantes],
            ['candidat' => 'Sossou Elom', 'classe' => '4e A', 'recu' => '08 déc. 2026', 'etat' => EtatInscription::EnAttente],
        ];
    }

    /** @return list<array{nom: string, matiere: string, classes: string}> */
    public static function enseignants(): array
    {
        return [
            ['nom' => 'Marie D.', 'matiere' => 'Mathématiques', 'classes' => '5e A, 5e B, 6e A'],
            ['nom' => 'Komi A.', 'matiere' => 'Français', 'classes' => '6e A, 6e B'],
            ['nom' => 'Yaovi S.', 'matiere' => 'Anglais', 'classes' => '4e A, 3e A'],
            ['nom' => 'Afi T.', 'matiere' => 'SVT', 'classes' => '5e A, 5e B'],
        ];
    }

    /** @return list<array{classe: string, matiere: string, enseignant: ?string, etat: EtatAffectation}> */
    public static function affectations(): array
    {
        return [
            ['classe' => '6e A', 'matiere' => 'Mathématiques', 'enseignant' => 'Marie D.', 'etat' => EtatAffectation::Affectee],
            ['classe' => '6e A', 'matiere' => 'Français', 'enseignant' => 'Komi A.', 'etat' => EtatAffectation::Affectee],
            ['classe' => '6e B', 'matiere' => 'Mathématiques', 'enseignant' => 'Marie D.', 'etat' => EtatAffectation::Affectee],
            ['classe' => '6e B', 'matiere' => 'Français', 'enseignant' => 'Komi A.', 'etat' => EtatAffectation::Affectee],
            ['classe' => '5e A', 'matiere' => 'Anglais', 'enseignant' => null, 'etat' => EtatAffectation::AAffecter],
        ];
    }

    /** @return array<string, string> */
    public static function enseignantsChoix(): array
    {
        return ['marie' => 'Marie D.', 'komi' => 'Komi A.', 'yaovi' => 'Yaovi S.', 'afi' => 'Afi T.'];
    }

    /** @return array<string, string> */
    public static function classesMatieres(): array
    {
        return ['5e-b-maths' => '5e B · Mathématiques', '6e-a-maths' => '6e A · Mathématiques', '6e-b-maths' => '6e B · Mathématiques'];
    }

    /** @return list<array{nom: string, niveau: string, eleves: int, titulaire: string}> */
    public static function classes(): array
    {
        return [
            ['nom' => '6e A', 'niveau' => '6e', 'eleves' => 38, 'titulaire' => 'Komi A.'],
            ['nom' => '6e B', 'niveau' => '6e', 'eleves' => 36, 'titulaire' => 'Afi T.'],
            ['nom' => '5e A', 'niveau' => '5e', 'eleves' => 40, 'titulaire' => 'Marie D.'],
            ['nom' => '5e B', 'niveau' => '5e', 'eleves' => 39, 'titulaire' => 'Yaovi S.'],
            ['nom' => '4e A', 'niveau' => '4e', 'eleves' => 35, 'titulaire' => 'Komi A.'],
            ['nom' => '3e A', 'niveau' => '3e', 'eleves' => 34, 'titulaire' => 'Marie D.'],
        ];
    }

    /** @return list<array{nom: string, coefficient: int, niveaux: string}> */
    public static function matieres(): array
    {
        return [
            ['nom' => 'Mathématiques', 'coefficient' => 4, 'niveaux' => '6e à 3e'],
            ['nom' => 'Français', 'coefficient' => 4, 'niveaux' => '6e à 3e'],
            ['nom' => 'Anglais', 'coefficient' => 2, 'niveaux' => '6e à 3e'],
            ['nom' => 'SVT', 'coefficient' => 2, 'niveaux' => '6e à 3e'],
            ['nom' => 'Histoire-Géo', 'coefficient' => 2, 'niveaux' => '6e à 3e'],
        ];
    }

    /** @return list<array{nom: string, classes: string, cycle: string}> */
    public static function niveaux(): array
    {
        return [
            ['nom' => '6e', 'classes' => '2 classes', 'cycle' => 'Collège'],
            ['nom' => '5e', 'classes' => '2 classes', 'cycle' => 'Collège'],
            ['nom' => '4e', 'classes' => '1 classe', 'cycle' => 'Collège'],
            ['nom' => '3e', 'classes' => '1 classe', 'cycle' => 'Collège'],
        ];
    }

    /** @return array<string, string> */
    public static function niveauxChoix(): array
    {
        return ['6e' => '6e', '5e' => '5e', '4e' => '4e', '3e' => '3e'];
    }

    /** @return list<array{slug: string, nom: string, periode: string, etat: EtatAnnee}> */
    public static function annees(): array
    {
        return [
            ['slug' => '2026-2027', 'nom' => '2026-2027', 'periode' => 'sept. 2026 – juil. 2027', 'etat' => EtatAnnee::Active],
            ['slug' => '2025-2026', 'nom' => '2025-2026', 'periode' => 'sept. 2025 – juil. 2026', 'etat' => EtatAnnee::Cloturee],
            ['slug' => '2024-2025', 'nom' => '2024-2025', 'periode' => 'sept. 2024 – juil. 2025', 'etat' => EtatAnnee::Cloturee],
        ];
    }

    /** @return array<string, mixed>|null */
    public static function annee(string $slug): ?array
    {
        return collect(self::annees())->firstWhere('slug', $slug);
    }

    /** @return list<array{classe: string, eleves: int, admis: ?int, redoublants: ?int, ajournes: ?int, etat: EtatPromotion}> */
    public static function promotions(): array
    {
        return [
            ['classe' => '6e A', 'eleves' => 38, 'admis' => 33, 'redoublants' => 4, 'ajournes' => 1, 'etat' => EtatPromotion::DecisionsValidees],
            ['classe' => '6e B', 'eleves' => 36, 'admis' => 30, 'redoublants' => 5, 'ajournes' => 1, 'etat' => EtatPromotion::DecisionsValidees],
            ['classe' => '5e A', 'eleves' => 40, 'admis' => null, 'redoublants' => null, 'ajournes' => null, 'etat' => EtatPromotion::DeliberationEnAttente],
        ];
    }

    /** @return list<array{controle: string, detail: string, niveau: NiveauControle, constat: string}> */
    public static function controlesCloture(): array
    {
        return [
            ['controle' => 'Notes verrouillées', 'detail' => 'Toutes les notes des 6 classes', 'niveau' => NiveauControle::Bloquant, 'constat' => '2 classes non validées'],
            ['controle' => 'Délibérations', 'detail' => 'Décisions finales validées', 'niveau' => NiveauControle::Bloquant, 'constat' => '4 classes en attente'],
            ['controle' => 'Documents', 'detail' => 'Bulletins générés', 'niveau' => NiveauControle::Avertissement, 'constat' => '2 classes sans bulletins'],
            ['controle' => 'Publications', 'detail' => 'Résultats publiés', 'niveau' => NiveauControle::Avertissement, 'constat' => '1 publication suspendue'],
        ];
    }
}
