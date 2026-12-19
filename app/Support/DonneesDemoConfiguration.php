<?php

namespace App\Support;

use App\Enums\EtatEnvoi;

/**
 * DONNÉES DE MAQUETTE de la configuration de l'établissement (maquettes « Configuration · … » et
 * « Historique des notifications ») — à supprimer avec les vrais modèles (lot 2).
 *
 * Les règles institutionnelles (arrondi, absences, mentions…) sont des PARAMÈTRES, jamais des constantes
 * dans le code (règles § 1). Les listes d'options ne contiennent que les valeurs vues sur la maquette :
 * les options réelles viendront de RM-001 (voir ETAT.md).
 */
final class DonneesDemoConfiguration
{
    /** @return array{nom: string, sigle: string, adresse: string, telephone: string, courriel: string, chef: string} */
    public static function etablissement(): array
    {
        return [
            'nom' => 'Complexe Scolaire Anne & Albert',
            'sigle' => 'CS2A',
            'adresse' => 'Lomé, Togo',
            'telephone' => '+228 22 00 00 00',
            'courriel' => 'contact@cs2a.tg',
            'chef' => 'Proviseur',
        ];
    }

    /** @return array<string, array<string, string>> champ => valeur => libellé */
    public static function optionsCalcul(): array
    {
        return [
            'methode' => ['ponderee' => 'Moyenne pondérée par les coefficients'],
            'arrondi' => ['centieme' => 'Au centième (2 décimales)'],
            'troncature' => ['aucune' => 'Aucune'],
            'exAequo' => ['meme_rang' => 'Même rang'],
            'absenceJustifiee' => ['exclue' => 'Exclue du calcul'],
            'absenceInjustifiee' => ['zero' => 'Compte comme zéro'],
            'dispense' => ['exclue' => 'Exclue du calcul'],
            'nonEvalue' => ['exclue' => 'Exclue du calcul'],
        ];
    }

    /** @return array<string, string> */
    public static function calcul(): array
    {
        return [
            'methode' => 'ponderee', 'arrondi' => 'centieme', 'troncature' => 'aucune', 'exAequo' => 'meme_rang',
            'absenceJustifiee' => 'exclue', 'absenceInjustifiee' => 'zero', 'dispense' => 'exclue', 'nonEvalue' => 'exclue',
        ];
    }

    /** @return array<string, array{libelle: string, actif: bool}> */
    public static function contenuBulletin(): array
    {
        return [
            'moyenne' => ['libelle' => 'Moyenne générale', 'actif' => true],
            'rang' => ['libelle' => 'Rang', 'actif' => true],
            'appreciation' => ['libelle' => 'Appréciation de l’enseignant', 'actif' => true],
            'decision' => ['libelle' => 'Décision du conseil', 'actif' => true],
            'moyenne_classe' => ['libelle' => 'Moyenne de la classe', 'actif' => false],
        ];
    }

    /** @return array<string, array{libelle: string, eleve: bool, parent: bool, courriel: bool}> */
    public static function notifications(): array
    {
        return [
            'publies' => ['libelle' => 'Résultats publiés', 'eleve' => true, 'parent' => true, 'courriel' => true],
            'suspendus' => ['libelle' => 'Résultats suspendus', 'eleve' => true, 'parent' => true, 'courriel' => false],
            'correction' => ['libelle' => 'Correction après publication', 'eleve' => true, 'parent' => true, 'courriel' => true],
            'bulletin' => ['libelle' => 'Bulletin disponible', 'eleve' => true, 'parent' => true, 'courriel' => true],
        ];
    }

    /** @return list<array{date: string, declencheur: string, destinataires: string, etat: EtatEnvoi}> */
    public static function envois(): array
    {
        return [
            ['date' => '12 déc. 2026 · 14:10', 'declencheur' => 'Résultats publiés', 'destinataires' => '412 destinataires', 'etat' => EtatEnvoi::Envoyee],
            ['date' => '12 déc. 2026 · 14:10', 'declencheur' => 'Résultats publiés', 'destinataires' => '3 destinataires', 'etat' => EtatEnvoi::Echec],
            ['date' => '29 nov. 2026 · 09:00', 'declencheur' => 'Résultats publiés', 'destinataires' => '440 destinataires', 'etat' => EtatEnvoi::Envoyee],
        ];
    }
}
