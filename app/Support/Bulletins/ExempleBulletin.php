<?php

namespace App\Support\Bulletins;

use App\Models\Etablissement;
use App\Models\Matiere;
use App\Support\Documents\EnLettres;
use App\Support\Documents\Identite;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/** Élève inventé pour l'aperçu de l'éditeur : aucune donnée réelle n'y apparaît. */
final class ExempleBulletin
{
    private const PROFESSEURS = ['AMEGAH Kossi', 'LAWSON Afi', 'KOFFI Yao', 'MENSAH Akossiwa', 'ADJO Komla'];

    /**
     * Les matières actives de l'école, ou une liste d'exemple tant qu'il n'y en a pas.
     *
     * @param  array<string, mixed>  $mise  déjà normalisée
     * @param  array{intitule: string, fonction: string, nom: string}  $textes
     * @return array<string, mixed>
     */
    public static function contenu(array $mise, array $textes): array
    {
        $matieres = Matiere::query()->where('actif', true)->orderBy('libelle')->limit(12)->pluck('libelle', 'id')->all()
            ?: [-1 => 'Physique-Chimie', -2 => 'SVT', -3 => 'Mathématiques', -4 => 'Français', -5 => 'Anglais', -6 => 'Histoire-Géo', -7 => 'EPS'];
        $lignes = [];

        foreach (array_keys($matieres) as $i => $id) {
            // Moyenne de classe, composition et coefficient variés, toujours les mêmes d'un aperçu à l'autre.
            [$classe, $compo, $coefficient] = [12 + ($i * 3) % 7, 11 + ($i * 5) % 8, 1 + $i % 3];
            $moyenne = BigDecimal::of($classe + $compo)->dividedBy(2, 2);
            $lignes[$id] = ['moyenne' => $moyenne, 'coefficient' => $coefficient, 'affichage' => [
                'matiere' => $matieres[$id], 'notes' => [(string) ($classe - 1), (string) ($classe + 1)],
                'moyenne_classe' => self::ecrire(BigDecimal::of($classe)), 'composition' => self::ecrire(BigDecimal::of($compo)),
                'moyenne' => self::ecrire($moyenne), 'coefficient' => (string) $coefficient, 'total' => self::ecrire($moyenne->multipliedBy($coefficient)),
                'rang' => (2 + $i % 9).'e', 'professeur' => self::PROFESSEURS[$i % count(self::PROFESSEURS)],
                'appreciation' => $mise['appreciation_automatique'] ? MiseEnPage::mention($mise, $moyenne) : null,
            ]];
        }

        $total = self::totaux($lignes);
        $moyenne = $total['moyenne'];
        $etablissement = Etablissement::query()->exists() ? Identite::lire() : [
            'nom' => 'Complexe Scolaire « Anne et Albert »', 'sigle' => 'CS2A', 'logo' => null, 'adresse' => 'Adresse de l’école', 'telephone' => 'Téléphone',
            'courriel' => null, 'chef_etablissement' => null, 'couleur_principale' => '#1265B5',
        ];

        return [
            'modele' => 1, 'mise' => $mise, 'intitule' => $textes['intitule'], 'signataire' => ['fonction' => $textes['fonction'], 'nom' => $textes['nom']],
            'etablissement' => $etablissement,
            ...($etablissement['logo'] === null ? ['logo' => Identite::image((string) file_get_contents(public_path('images/logo-cs2a.png')))] : []),
            'eleve' => ['nom' => 'EXEMPLE', 'prenoms' => 'Élève', 'matricule' => '0000', 'date_naissance' => '01/01/2013', 'lieu_naissance' => 'Lomé', 'nouveau' => false, 'redoublant' => false],
            'annee' => '2026-2027', 'periode' => 'Trimestre 3', 'classe' => '4e A', 'effectif' => 42, 'titulaire' => self::PROFESSEURS[0], 'base' => '20',
            'groupes' => self::groupes($mise, $lignes),
            'totaux' => $total, 'moyenne' => $moyenne, 'lettres' => EnLettres::ecrire($moyenne), 'mention' => MiseEnPage::mention($mise, BigDecimal::of(str_replace(',', '.', $moyenne))),
            'rang' => '2e', 'statistiques' => ['forte' => '17,93', 'moyenne' => '12,93', 'faible' => '8,01'],
            'periodes' => [['periode_id' => 0, 'libelle' => 'Trimestre 1', 'moyenne' => '13,92', 'rang' => '3e'], ['periode_id' => 0, 'libelle' => 'Trimestre 2', 'moyenne' => '14,88', 'rang' => '1er']],
            'annuelle' => ['moyenne' => '14,44', 'rang' => '2e'],
            'suivi' => ['valeurs' => [], 'distinctions' => array_column(array_slice($mise['distinctions'], 0, 1), 'cle')],
            'observation' => 'Bon travail, continuez.', 'decision' => 'Admis — 3e', 'version' => 1, 'etabli_le' => '10/07/2027',
        ];
    }

    /**
     * @param  array<string, mixed>  $mise
     * @param  array<int, array<string, mixed>>  $lignes
     * @return list<array<string, mixed>>
     */
    private static function groupes(array $mise, array $lignes): array
    {
        $groupes = [];

        foreach ($mise['groupes'] as $groupe) {
            $siennes = array_intersect_key($lignes, array_flip($groupe['matieres']));
            $lignes = array_diff_key($lignes, $siennes);
            $groupes[] = ['libelle' => $groupe['libelle'], 'lignes' => array_column($siennes, 'affichage'), 'total' => self::totaux($siennes)];
        }

        $groupes[] = ['libelle' => null, 'lignes' => array_column($lignes, 'affichage'), 'total' => null];

        return array_values(array_filter($groupes, fn (array $g): bool => $g['lignes'] !== []));
    }

    /**
     * @param  array<int, array<string, mixed>>  $lignes
     * @return array{moyenne: string, coefficient: string, total: string}
     */
    private static function totaux(array $lignes): array
    {
        $coefficients = array_sum(array_column($lignes, 'coefficient'));
        $total = array_reduce($lignes, fn (BigDecimal $s, array $l): BigDecimal => $s->plus($l['moyenne']->multipliedBy($l['coefficient'])), BigDecimal::zero());

        return [
            'moyenne' => self::ecrire($total->dividedBy(max(1, $coefficients), 2, RoundingMode::HalfUp)),
            'coefficient' => (string) $coefficients, 'total' => self::ecrire($total),
        ];
    }

    private static function ecrire(BigDecimal $valeur): string
    {
        return str_replace('.', ',', $valeur->toScale(2)->toString());
    }
}
