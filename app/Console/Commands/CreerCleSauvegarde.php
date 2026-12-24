<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Crée la clé des sauvegardes dans .env. Refuse de remplacer une clé : les anciennes sauvegardes seraient perdues. */
#[Signature('sauvegardes:creer-cle')]
#[Description('Crée la clé de chiffrement des sauvegardes')]
class CreerCleSauvegarde extends Command
{
    public function handle(): int
    {
        $chemin = $this->laravel->environmentFilePath();
        $contenu = is_file($chemin) ? (string) file_get_contents($chemin) : '';

        if (filled(config('sauvegardes.cle')) || preg_match('/^SAUVEGARDE_CLE=\S/m', $contenu) === 1) {
            $this->error('Une clé existe déjà : la remplacer rendrait les anciennes sauvegardes illisibles.');

            return self::FAILURE;
        }

        $ligne = 'SAUVEGARDE_CLE='.base64_encode(random_bytes(32));
        $nouveau = preg_replace('/^SAUVEGARDE_CLE=[ \t]*$/m', $ligne, $contenu, 1, $remplacee);
        $nouveau = $remplacee === 1 ? $nouveau : rtrim($contenu)."\n\n".$ligne."\n";

        if (file_put_contents($chemin, $nouveau, LOCK_EX) === false) {
            $this->error('Le fichier .env ne peut pas être modifié.');

            return self::FAILURE;
        }

        $this->info('Clé créée dans le fichier .env (SAUVEGARDE_CLE).');
        $this->warn('Gardez-en une copie hors du serveur : sans elle, aucune sauvegarde ne pourra être relue.');

        return self::SUCCESS;
    }
}
